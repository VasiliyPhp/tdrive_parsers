<?php
	
	require '../Parser.php';
	
	class IrbisParser extends Parser {
		
		private $props = [];
		
		public function grab(){

			// $needle_cats = [
			
			// '/',
			
			// ];
			
			// foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site);
			// }
			// $this->j($this->props);
			
		}
		
		private function get_content ($cat_url) {
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			// $this->j(pq($doc)->__toString());
			// $this->j('Категория ' . $cat_url, 0);
			foreach(pq('.portfolio-container .portfolio-item') as $product_item) {
				
				$product = [];
				
				$product['link'] = $this->site . pq('.portfolio-wrap>a', $product_item)->attr('href');
				$this->j($product['link'], 0);
				$product['manufacturer'] = 'IRBIS'; 
				$category = pq($product_item)->attr('class');
				$category = substr($category, strpos($category, 'filter'));
				$product['category'] = trim($category);
				// sleep(1);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				$product['name'] = trim(pq('.breadcrumbs h2')->text());
				
				$product['h1'] = $product['name'];
				
				$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
				
				$price = 0;
				foreach( pq('.portfolio-info li') as $_pil ) {
					
					if( trim(pq('strong:eq(0)', $_pil)->text()) == 'Стоимость' ) {
						pq('strong:eq(1) del', $_pil)->remove();
						$price = intval(preg_replace('/\D/', '', pq('strong:eq(1)', $_pil)->text()));
						
						$product['price'] = $price;
						break;
						
					}
					
				}
				// $this->j($product);
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'], 0);
					// $good_doc->unloadDocument();
					// continue;
				
				}
				
				
				$product['vendor'] = $this->vendor;
				
				$description = pq('#portfolio-details .container:eq(1) div.col-lg-12');
				
				$product['description'] = $description->html();
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.portfolio-details-slider .swiper-slide img') as $img)	{

					if( ++$count_imgs > 10 ){
						break;
					}
					
					$product['img'][] = $this->site . pq($img)->attr('src');
					$product['img'] = array_unique($product['img']);
				}
				
				
				if(!count($product['img'])) {
					$this->j('нет картинки - ' . $product['link']);
					$good_doc->unloadDocument();
					continue;
				}

				// $this->j($product);continue;
				// поиск атрибутов
				$props_aliases = [
					'Рабочий обьём'=>'Рабочий объём двигателя, см3',
					'Сухая масса'=>'Вес (кг)',
					'Объём бензобака'=>'Объем топливного бака, л',
					'Скорость'=>'Максимальная скорость, км/ч',
					'Коробка передач'=>'Тип коробки передач',
					'Система питания'=>'Система впрыска топлива',
					'Мощность, л.с. при об/мин'=>'Мощность мотора, л.с.', 
					'Система охлаждения'=>'Система охлаждения',
					'Система запуска'=>'Система запуска',
					'Тип'=>'Тип',
					'Рама'=>'Рама',
					'Передняя подвеска'=>'Передняя подвеска',
					'Задняя подвеска'=>'Задняя подвеска',
					'Тормозная система'=>'Тормозная система',
					'Крутящий момент, Н-м при об/мин'=>'Крутящий момент, Нм',
					'Высота по седлу'=>'Высота по седлу, мм',
					'Колёса'=>'Колёса',
					'Передние шины'=>'Передние шины',
					'Задние шины'=>'Задние шины',
					'Гусеница'=>'Гусеница д/ш',
				];
				
				$product['props'] = [];
				$props = [];
				
				$product['type']  = null;
				// $product['engine_type'] = null;
				foreach(pq('#tab-4 .detail_param_item') as $prop) {
					
					$prop_name = trim(pq($prop)->find('.l')->text());
					$prop_val = trim(pq($prop)->find('.r')->text());
					
					// $this->props[] = $prop_name;
					// $this->props = array_unique($this->props);
					// continue;
					if( !array_key_exists($prop_name, $props_aliases) ) {
						continue;
					}
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					
					if(in_array($prop_name, ['Вес (кг)', 'Объем топливного бака, л'])) {
						$prop_val = floatval($prop_val);
					}
					
					if(in_array($prop_name, ['Высота по седлу, мм', 'Максимальная скорость, км/ч', 'Рабочий объём двигателя, см3'])) {
						$prop_val = intval($prop_val);
					}
					
					if($prop_name == 'Тип') {
						$product['type'] = $prop_val;
						continue;
					}
					if($prop_name == 'Мощность мотора, л.с.') {
						$_parts = preg_split('/(при|\/)/', $prop_val, 2);
						// $this->j($_parts,0);
						$prop_val = $_parts[0];
						$is_kWt = strpos( 'кВт', $prop_name ) !== false;
						if( $is_kWt ) {
							$prop_val = floatval(number_format( 1.36 * floatval($prop_val), 1 ));
						}
						else {
							$prop_val = floatval(number_format( floatval($prop_val), 1 ));
						}
					}
					$product['props'][$prop_name] = [$prop_name, $prop_val];
				}
				
				// $this->j($product);
				// continue;
								
				
				switch($product['category']) {
				
					case ('filter-circle') :
						if(isset($product['manufacturer'])) {
							$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Мотоциклы ' . $product['manufacturer'];
						}
						else {
							$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы';
						}
						if( $product['type']  == 'Внедорожный мотоцикл' ) {
							$product['vendor_category'][] = 'Кроссовые';
							$product['vendor_category_aliases']['Кроссовые'] = 'Кроссовые мотоциклы';
						}
						break;
				
					case ('filter-moto') :
						
						if(isset($product['manufacturer'])) {
							$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики ' . $product['manufacturer'];
						} else {
							$product['vendor_category'][] = 'Мотобуксировщики, мотособаки';
						}
						// $this->j($product['props']['Мощность мотора, л.с.'],0);
						if( isset($product['props']['Мощность мотора, л.с.']) and $product['props']['Мощность мотора, л.с.'][1] == '15' ) {
							$product['vendor_category'][] = 'Мотобуксировщики 15 л.с.';
							// $this->j($product['props']['Мощность мотора, л.с.'] );
						}
						// $this->j($product);
						break;
				
					case ('filter-snow2') :

					case ('filter-snow') :
						
						if(isset($product['manufacturer'])) {
							$product['vendor_category'][] = 'Мототехника@@Снегоходы@@Снегоходы ' . $product['manufacturer'];
						} else {
							$product['vendor_category'][] = 'Мототехника@@Снегоходы';
						}
						break;
						
					case ('filter-quadro') :
						
						if(isset($product['manufacturer'])) {
							$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Квадроциклы ' . $product['manufacturer'];
						} else {
							$product['vendor_category'][] = 'Мототехника@@Квадроциклы';
						}
						if( $product['type']  == 'Утилитарный квадроцикл' ) {
							$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Утилитарные';
						}
						$product['vendor_category_aliases']['Утилитарные'] = 'Утилитарные квадроциклы';						
						break;
				
				}
				
				if(!isset($product['vendor_category']) or !count($product['vendor_category'])) {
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
			}
			// j('ищем другую страницу',0);
			$next_page = $doc->find('.page-link.-next');
			if($next_page->length){
				$href = $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
	}
	
	$Parser = new IrbisParser('irbismotors.ru', 'https://irbismotors.ru');
	
	$Parser->exec();
