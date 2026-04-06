<?php
	
	require '../Parser.php';
	
	class AdmiralspbParser extends Parser {
		
		private $props = [];
		
		public function grab(){
			
			$needle_cats = [
			
			'/boat/',
			
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			$this->j('категория ' . $cat_url, 0);
			
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			// $this->j($doc->__toString());
			foreach(pq('.item-product-content') as $product_item) {
				
				if( strpos(pq('p', $product_item)->text(), 'Нет в наличии') !== false ) {
					continue;
				}
				
				$product = [];	
				
				// sleep(1);
				$product['link'] = pq('>a.woocommerce-loop-product__link', $product_item)->attr('href');
				// $this->j($product['link'],0);
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$_name = explode('›', pq('.woocommerce-breadcrumb')->text());
				$name = array_pop($_name);
				$product['category'] = $category = array_pop($_name);
				$product['name'] = trim(preg_replace('/\s+/', ' ', $name));
				if(!$product['name']) {
					// $this->j('нет названия - ' . $product['link'],0);
					$good_doc->unloadDocument();
					$this->get_content($product['link']);
					continue;
					
				}
				pq('.summary.info-product-inner .price del')->remove();
				pq('.summary.info-product-inner .price .woocommerce-Price-amount:eq(0)')->find('.woocommerce-Price-currencySymbol')->remove();
				$product['price'] =  intval(preg_replace('/\D/', '', pq('.summary.info-product-inner .woocommerce-Price-amount:eq(0)')->text()));
				
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'],0);
					// $good_doc->unloadDocument();
					// continue;
					
				}
				$product['h1'] = $product['name'];
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				$product['manufacturer'] = 'Адмирал';
				
				foreach(pq('#tab-description img') as $desc_img) {
					pq( $desc_img )->attr('src', $this->site . pq( $desc_img )->attr('src'));
				}
				
				pq('#tab-description h2')->remove();
				pq('#tab-description .complete-set')->remove();
				$description = pq('#tab-description')->html();
				
				$product['description'] = $description;
				
				pq('#tab-комплектация p')->remove();
				$dop_desc = pq('#tab-комплектация');
				$product['description'] = $product['description'] . $dop_desc->html();
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.woocommerce-product-gallery__image a') as $img)	{
					
					if(++$count_imgs > 10){
						break;
					}
					
					$product['img'][] = pq($img)->attr('href');
				}
				// $this->j($product);
				
				// поиск атрибутов
				$props_aliases = [
				'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
				'Рабочий объем цилиндра, см.куб'=>'Рабочий объём двигателя, см3',
				'Вес в упаковке, кг'=>'Вес в упаковке (кг)',
				'Сухой вес, кг'=>'Вес (кг)',
				'Вес мотора (кг)'=>'Вес (кг)',
				'Высота транца (мм):'=>'Высота транца, мм',
				'Масса лодки (кг):'=>'Вес (кг)',
				'Вес, кг.'=>'Вес (кг)',
				'Габариты ВxШxД (мм)'=>'Габаритные размеры мм.',
				'Габариты, мм'=>'Габаритные размеры мм.',
				'Габариты, мм.'=>'Габаритные размеры мм.',
				'Грузоподъемность (кг):'=>'Грузоподъемность, кг',
				'Диаметр баллонов (мм):'=>'Диаметр баллона, см',
				'Диаметр цилиндра / ход поршня, мм.'=>'Диаметр цилиндра / ход поршня, мм',
				'Длина (мм):'=>'Длина, см',
				'Длина кокпита (мм):'=>'Длина кокпита, см',
				'Кол-во отсеков'=>'Количество отсеков',
				'Количество передач'=>'Кол-во передач',
				'Макс. мощность мотора, л.с.'=>'Мощность мотора, л.с.',
				'Мощность, л.с / кВт'=>'Мощность мотора, л.с.',
				'Максимальная мощность мотора, л.с'=>'Мощность мотора, л.с.',
				'Max мощность мотора (л.с.):'=>'Мощность мотора, л.с.',
				'Максимальные обороты (об/мин)'=>'Максимальные обороты двигателя, об/мин',
				'Максимальные рабочие обороты (об/мин)'=>'Максимальные обороты двигателя, об/мин',
				'Напряжение питания (в)'=>'Напряжение, В',
				'Пассажировместимость, чел.'=>'Пассажировместимость',
				'Передаточное отношение редуктора'=>'Передаточное отношение',
				'Толщина транца(мм):'=>'Толщина транца, мм',
				'Тип днища:'=>'Тип днища',
				'Цвета'=>'Цвет',
				'Ширина (мм):'=>'Ширина, см',
				'Ширина кокпита (мм):'=>'Ширина кокпита, см',
				];
				
				$product['props'] = [];
				
				foreach(pq('.attribute-line') as $prop) {
					$prop_name = trim(pq('.attribute-name', $prop)->text());
					$prop_val = trim(pq('.attribute-value', $prop)->text());
					
					// $this->props[] = $prop_name;
					// $this->props = array_unique($this->props);
					// continue;
					
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					
					if(!$prop_val || $prop_val == '-') {
						continue;
					}
					
					if( !in_array($prop_name,  $props_aliases) ) {
						continue;
					}
					if( in_array($prop_name, ['Диаметр баллона, см', 'Длина, см','Ширина, см', 'Длина кокпита, см', 'Ширина кокпита, см']) ) {
						$prop_val = floatval(str_replace(',','.',$prop_val)) / 10;
					}
					$product['props'][] = [$prop_name, $prop_val];
				}
				// continue;
				// $this->j($product);
				
				// РИБЫ
				if( strpos($product['name'], 'RIB') !== false ) {
					$product['vendor_category'][] = 'Лодки и катера@@Лодки RIB ( РИБ )';
				}// катамараны
				elseif( strpos($product['name'], 'Катамаран') !== false ) {
					$product['vendor_category'][] = 'Лодки и катера@@Катамараны';
				}// пвх
				else {
					$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'];
					if( strpos($product['category'], 'НДНД') !== false ) {
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Лодки с надувным дном';
					}
					if( strpos($product['category'], 'Гребные') !== false ) {
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Гребные лодки';
					}
					if( strpos(mb_strtolower($product['description']), 'пайол') !== false ) {
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Пайольные';
					}
					$col_props = array_column($product['props'], 1, 0);
					$vendor_category = 'Лодки и катера@@Лодки ПВХ';
					
					if( isset($col_props['Тип пола']) && in_array($col_props['Тип пола'], ['алюминиевый','фанерный']) ) {
						$product['vendor_category'][] = $vendor_category . '@@Пайольные';
					}
					
					// раскидываем по категориям тегов по длине лодки
					if(isset($col_props['Длина, см'])){
						$length = (int)$col_props['Длина, см'];
						if( $length >= 300 && $length <= 350) {
							$product['vendor_category'][] = $vendor_category . '@@от 3 до 3,5 м';
						}
						if( $length > 350 && $length < 400) {
							$product['vendor_category'][] = $vendor_category . '@@от 3.6 до 3.9 м';
						}
						if( $length >= 400 && $length <= 500) {
							$product['vendor_category'][] = $vendor_category . '@@от 4 до 5 м';
						}
					}
					
					if( isset($col_props['Мощность мотора, л.с.']) ) {
						switch($col_props['Мощность мотора, л.с.']) {
							case '15' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 15 л/с';
							break;
							
							case '9,8' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 9,9 л/с';
							break;
							
							case '9.8' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 9,9 л/с';
							break;
							
							case '9,9' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 9,9 л/с';
							break;
							
							case '9.9' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 9,9 л/с';
							break;
							
							case '5' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 5 л/с';
							break;
							
						}
					}
				}
				
				// $this->j($product);
				
				$good_doc->unloadDocument();
				$goods = [];
				if(file_exists(static::CACHE_FILE)){
					$goods = unserialize(file_get_contents(static::CACHE_FILE));
				}
				
				$goods[] = $product;
				file_put_contents(static::CACHE_FILE, serialize($goods));
				// return;
			}
			// j('ищем другую страницу',0);
			$next_page = $doc->find('.bx-pag-next a');
			if($next_page->length){
				$href = $this->site . $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			// $this->j($goods);
		}
		
	}
	
	$Parser = new AdmiralspbParser('admiralspb.com', 'http://admiralspb.com');
	
	$Parser->exec();
