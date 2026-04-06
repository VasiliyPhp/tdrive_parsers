<?php
	
	require '../vendor/JSON.php';
	require '../Parser.php';
	
	class AltairProParser extends Parser {
		
	
		private $props = [];
		
		public function grab(){

			$needle_cats = [
			'/product-category/lodki-pvh/',
			// '/catalog/motory/lodochnye-motor-fregat/',
			// '/catalog/aksessuary/vodometnye-nasadki',
			// '/catalog/sap-doski',
			];
			
			$doc = phpQuery::newDocumentHtml(file_get_contents($this->site . $needle_cats[0]));
			
			$_needle_cats = [];
			foreach(pq('.product-categories .current-cat li:not(.cat-parent)>a') as $_nc) {
				$_needle_cats[] = pq($_nc)->attr('href');
			}
			$doc->unloadDocument();

			foreach($_needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($cat);
			}
			// $this->j($this->props);
			
		}
		
		private function get_content ($cat_url) {
			
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			
			foreach(pq('.products  .product .wd-entities-title a') as $link) {

				// sleep(1);
				
				$product = [];	
				$product['link']  = pq($link)->attr('href');	
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());

				$price = pq('.summary-inner p.price');
				$price->find('del')->remove();
				$price->find('.woocommerce-Price-currencySymbol')->remove();
				$price = intval(preg_replace('/(&nbsp;|\s)/', '', pq('bdi', $price)->text()));
				
				$product['price'] = $price;
				// $this->j($product);
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link']);
					$good_doc->unloadDocument();
					continue;
				
				}
				
				$product['name']  = pq('h1.product_title')->text();
				$product['model'] = $product['name'];
				$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
				$product['h1'] = $product['name'];
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				$product['manufacturer'] = 'ALTAIR';
				
				$description = pq('#tab-description .wc-tab-inner ');
				foreach(pq('a', $description) as $_a) {
					pq($_a)->replaceWith(pq($_a)->text()); 
				}
				// if(pq('a', $description)->length) {
					// echo $description; die;
				// }
				$product['description'] = $description->html();
				$product['short_description'] = pq('.woocommerce-product-details__short-description p')->text();
				
				$product['description'] .= pq('.woocommerce-product-attributes')->html();
				
				if(pq('#tab-wd_custom_tab')->length) {
					$product['description'] .= '<h3>Комплектация</h3>';
					$product['description'] .= pq('#tab-wd_custom_tab ul')->html();
				}
				
				$product['category'] = $category = trim(pq('.woocommerce-breadcrumb>a:last')->text());
				
				$product = array_map('trim', $product);
				// $this->j($product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.woocommerce-product-gallery__wrapper .product-image-wrap a') as $key=>$img)	{
					if ( $key == 1 ) {
						continue;
					}
					if(++$count_imgs > 10){
						break;
					}
					
					$product['img'][] = pq($img)->attr('href');
					$product['img'] = array_unique($product['img']);
				}
				if(!count($product['img']) ) {
					$this->j('нет картинок - ' . $product['link'], 0 );
					$good_doc->unloadDocument();
					continue;
				}
				// $this->j($product);continue;
				
				// поиск атрибутов
				$props_aliases = [
					'Max мощность мотора, л.с.'=>'Мощность мотора, л.с.',
					'Вес лодки (кг)'=>'Вес (кг)',
					'Вес лодки, кг'=>'Вес (кг)',
					'Вес, кг'=>'Вес (кг)',
					'Грузоподъемность, кг'=>'Грузоподъемность, кг',
					'Длина кокпита, м'=>'Длина кокпита, см',
					'Длина лодки (см)'=>'Длина, см',
					'Длина, м'=>'Длина, см',
					'Модель лодки'=>'Модель лодки',
					'Киль'=>'Киль',
					'Мощность (л.с.)'=>'Мощность мотора, л.с.',
					'Мощность мотора (л.с.)'=>'Мощность мотора, л.с.',
					'Объем (куб. см)'=>'Рабочий объём двигателя, см3',
					'Пассажировместимость'=>'Пассажировместимость',
					'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
					'Тип днища'=>'Тип днища',
					'Ширина кокпита, м'=>'Ширина кокпита, см',
					'Ширина лодки (см)'=>'Ширина, см',
					'Ширина, м'=>'Ширина, см',
					
				];
				
				$product['props'] = [];
				
				foreach(pq('#tab-additional_information table tr') as $prop) {
					$prop_name = trim(pq('.woocommerce-product-attributes-item__label', $prop)->text());
					$prop_val = trim(pq('.woocommerce-product-attributes-item__value', $prop)->text());
					
					// $this->props[] = $prop_name;
					// $this->props = array_unique($this->props);
					// continue;
					
					if( !array_key_exists($prop_name, $props_aliases) ) {
						continue;
					}
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					
					if($prop_name == 'Модель лодки') {
						$product['model'] = $product['sku'] = $prop_val;
						continue;
					}
					
					if($prop_name == 'Длина, см') {
						$prop_val =  floatval($prop_val) * 100;
					}
					
					if($prop_name == 'Ширина, см') {
						$prop_val =  floatval($prop_val) * 100;
					}
					
					if($prop_name == 'Ширина кокпита, см') {
						$prop_val =  floatval($prop_val) * 100;
					}
					
					if($prop_name == 'Длина кокпита, см') {
						$prop_val =  floatval($prop_val) * 100;
					}
					
					if($prop_name == 'Мощность мотора, л.с.') {
						$prop_val =  floatval($prop_val);
					}
					
					$product['props'][$prop_name] = [$prop_name, $prop_val];
				}
				// $this->j($product);
				// continue;
				$col_props = array_column($product['props'], 1, 0);
				
				if($category == 'РИБ') {
					$product['vendor_category'][] = 'Лодки и катера@@ЛОДКИ RIB ( РИБ )@@Лодки РИБ ' . $product['manufacturer'];
				}
				else {
					$vendor_category = 'Лодки и катера@@Лодки ПВХ';
					$product['vendor_category'][] = $vendor_category . '@@Лодки ' . $product['manufacturer'];
					if(isset($product['category']) ) {
						$product['vendor_category'][] = $vendor_category . '@@Лодки ' . $product['manufacturer'] . '@@' . $product['category'];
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
					if($category == 'Гребные лодки ПВХ'){
						$product['vendor_category'][] = $vendor_category . '@@Гребные лодки';
					}
					
					if( isset($col_props['Тип днища']) && $col_props['Тип днища'] == 'НДНД') {
						$product['vendor_category'][] = $vendor_category . '@@Лодки с надувным дном';
					}
					if( isset($col_props['Тип днища']) && $col_props['Тип днища'] == 'Пайол') {
						$product['vendor_category'][] = $vendor_category . '@@Пайольные';
					}
					if( isset($col_props['Киль']) && $col_props['Киль'] == 'Да') {
						$product['vendor_category'][] = $vendor_category . '@@Килевые';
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
				
							
				if( !isset($product['vendor_category']) || !count($product['vendor_category']) ) {
					$this->j('Нет категории ' . $product['category'],0);
					$this->j('Нет категории ' . $product['link']);
					$this->j($product);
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
			$next_page = $doc->find('.module-pagination a.flex-next');
			if($next_page->length){
				$href = $this->site . $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
	}
	
	$Parser = new AltairProParser('altair-pro.ru', 'https://altair-pro.ru');
	
	$Parser->exec();
