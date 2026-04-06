<?php
	
	require '../Parser.php';
	
	class RogerBoatParser extends Parser {
		
		private $props = [];
		
		public function grab(){
			
			$needle_cats = [
			
			'/c/lodki-rib/',
			'/c/lodki-pvh/',
			'/c/lodki-pnd/',
			'/c/aviaboat/',
			
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
				// $this->j($this->props);
			
		}
		
		private function get_content ($cat_url) {
			$this->j('категория ' . $cat_url, 0);
			
			$doc = phpQuery::newDocumentHtml($this->_file_get_contents($cat_url)); 
			// $doc = phpQuery::newDocumentHtml(file_get_contents($cat_url)); 
			// $doc = phpQuery::newDocumentHtml(file_get_contents($this->site )); 
			// $this->j(htmlspecialchars($doc->__toString()));
			foreach(pq('.catalog_items .product-item-container_ a.card-title') as $product_item) {
				
				$product = [];	
				
				// sleep(1);
				$product['link'] = $this->site . pq($product_item)->attr('href');
				$this->j($product['link'], 0);
				$good_doc = phpQuery::newDocumentHtml($this->_file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$product['name'] = trim(pq('.breadcrumb>li:last')->remove()->text());
				$product['series'] = trim(pq('.breadcrumb>li:last')->remove()->text());
				$product['category'] = trim(pq('.breadcrumb>li:last')->remove()->text());
				if ( $product['category'] === 'Главная' ) {
					$product['category'] = $product['series'];	
					unset($product['series']);
				}
				
				$product['tag'] = [];
				$product['price'] =  intval(preg_replace('/\D/', '', pq('.price-procuct_detaly .card-price span:eq(0)')->text()));
				
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'],0);
					// $good_doc->unloadDocument();
					// continue;
					
				}
				$product['h1'] = $product['name'];
				$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
				$product['vendor'] = $this->vendor;
				$product['manufacturer'] = 'Roger';
				foreach(pq('.product-item-detail-slider-controls-block') as $img_block) {
					foreach( pq('img', $img_block) as $key=>$img ) {
						$product['img'][] = $this->site . pq($img)->attr('src');
						$product['img'] = array_unique($product['img']);
						if( $key == 3 ) {
							break;
						}
					}
				}
				if(!count($product['img']) ) {
					$this->j('нет картинок - ' . $product['link'], 0 );
					$good_doc->unloadDocument();
					continue;
				}
				// $this->j($product);
				
				$product['description'] = pq('.content_product-detaly-advantages')->html();
				foreach(pq('.module-specifications>.row table a') as $__a) {
					pq($__a)->replaceWith('');
				}
				$product['description'] .= pq('.module-specifications>.row table')->html();
				// $this->j($product);
				
				// поиск атрибутов
				$props_aliases = [
				'Максимальная мощность подвесного мотора (л.с.)'=>'Мощность мотора, л.с.',
				'Мощность двигателя'=>'Мощность мотора, л.с.',
				'Тип лодки'=>'Тип лодки',
				'Длина (мм)'=>'Длина, см',
				'Ширина (мм)'=>'Ширина, см',
				'Диаметр баллона (мм)'=>'Диаметр баллона, см',
				'Внутренняя длина кокпита (мм)'=>'Длина кокпита, см',
				'Внутренняя ширина кокпита (мм)'=>'Ширина кокпита, см',
				'Пассажировместимость (чел)'=>'Пассажировместимость',
				'Вместимость (чел)'=>'Пассажировместимость',
				'Толщина транца'=>'Толщина транца, мм',
				'Толщина дна'=>'Толщина днища, мм',
				'Вес комплекта (кг)'=>'Вес (кг)',
				'Вес (кг)'=>'Вес (кг)',
				'Материал пвх (баллоны), плотность (гр/м2)'=>'Материал ПВХ баллоны, гр/кв м',
				'Количество надувных отсеков'=>'Кол-во надувных отсеков',
				'Тип днища'=>'Тип днища',
				'Двигатель'=>'Двигатель',
				
				'Масса лодки (кг):'=>'Вес (кг)',
				'Вес, кг.'=>'Вес (кг)',
				'Габариты ВxШxД (мм)'=>'Габаритные размеры мм.',
				'Габариты, мм'=>'Габаритные размеры мм.',
				'Габариты, мм.'=>'Габаритные размеры мм.',
				'Грузоподъемность (кг)'=>'Грузоподъемность, кг',
				'Цвета'=>'Цвет',
				];
				
				$product['props'] = [];
				
				foreach(pq('.module-specifications>.row table tr') as $prop) {
					pq('td:eq(0) .hint', $prop)->remove();
					$prop_name = trim(pq('td:eq(0)', $prop)->text());
					$prop_val = trim(pq('td:eq(1)', $prop)->text());
					
					$this->props[] = $prop_name;
					$this->props = array_unique($this->props);
					// continue;
					if( !array_key_exists($prop_name, $props_aliases) ) {
						continue;
					}
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					
					if(!$prop_val || $prop_val == '-') {
						continue;
					}
					
					if(in_array($prop_name, ['Высота по седлу, мм', 'Максимальная скорость, км/ч', 'Рабочий объём двигателя, см3'])) {
						$prop_val = intval($prop_val);
					}
					if( !in_array($prop_name,  $props_aliases) ) {
						continue;
					}
					if( in_array($prop_name, ['Диаметр баллона, см', 'Длина, см','Ширина, см', 'Длина кокпита, см', 'Ширина кокпита, см']) ) {
						$prop_val = floatval(str_replace(',','.',$prop_val)) / 10;
					}
					$product['props'][$prop_name] = [$prop_name, $prop_val];
				}
				// $this->j($product);
				// continue;
				
				$product['tag'][] = $product['props']['Тип днища'][1] ?? null;
				$product['tag'][] = isset( $product['props']['Длина, см'] ) ?  $product['props']['Длина, см'][1] . ' см' : null;
				$product['tag'][] = isset( $product['props']['Мощность мотора, л.с.'] )? $product['props']['Мощность мотора, л.с.'][1] . ' л.с.' : null;
				$product['tag'] = array_filter($product['tag']);
				if( $product['series'] ) {
					'@@' . $product['series'];
				}
				switch($product['category']) {
					
					case ('Аэролодки') :
						$product['vendor_category'][] = 'Лодки и катера@@Аэролодки@@Аэролодки ' . $product['manufacturer'];
						break;
				
					case ('Лодки ПВХ') :
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'] . $product['series'];
						
						if(isset($product['props']['Тип днища']) ){
							if( $product['props']['Тип днища']  == 'Пайольное' ) {
								$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Пайольные';
							}
							if( $product['props']['Тип днища']  == 'НДНД' ) {
								$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Лодки с надувным дном';
							}
						}
						
						if( stripos($product['name'], 'гребная') !== false ) {
							$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Гребные лодки';							
						}
						
						$col_props = array_column($product['props'], 1, 0);
						$vendor_category = 'Лодки и катера@@Лодки ПВХ';
						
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
						break;
				
					case ('Лодки ПНД') :
						$product['vendor_category'][] = 'Лодки и катера@@Лодки ПНД@@Лодки ' . $product['manufacturer'] . $product['series'];
						break;
				
					case ('Лодки РИБ') :
						$product['vendor_category'][] = 'Лодки и катера@@Лодки RIB ( РИБ )@@Лодки РИБ ' . $product['manufacturer'] . $product['series'];
						break;
				
				}
					
					
				if(!count($product['vendor_category'])) {
					$this->j($product,0);
					$this->j('Нет категории у ' . $product['link']);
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
		
		private function _file_get_contents ( $url, $post = null ) {
			
			$ch = curl_init( $url );
			if ($post) {
				curl_setopt($ch, CURLOPT_POST, 1);
				curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post, '', '&'));
			}
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_COOKIE, "beget=begetok");
			// curl_setopt($ch, CURLOPT_COOKIEFILE, __DIR__ . '/cookie.txt');
			// curl_setopt($ch, CURLOPT_COOKIEJAR, __DIR__ . '/cookie.txt');
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36');
			curl_setopt($ch, CURLOPT_HEADER, false);
			
			$html = curl_exec($ch);
			curl_close($ch);	
			return $html;
		}
		
	}
	
	$Parser = new RogerBoatParser('roger-boat.ru', 'https://roger-boat.ru');
	
	$Parser->exec();
