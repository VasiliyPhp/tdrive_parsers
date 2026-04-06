<?php
	
	require '../Parser.php';
	
	class SeanovoNskParser extends Parser {
		
		public function grab(){
			
			$needle_cats = [
			
			'/catalog/lodochnye_motory_condor/2_taktnye_condor/',
			'/catalog/lodochnye_motory_condor/4_taktnye_condor/',
			'/catalog/lodochnye_motory_condor/vodomyetnye_nasadki_condor/',
			
			'/catalog/lodochnye_motory_seanovo/2_taktnye_seanovo/',
			'/catalog/lodochnye_motory_seanovo/4_taktnye_seanovo/',
			'/catalog/lodochnye_motory_seanovo/vodometnye_motory_i_nasadki_seanovo/',
			
			'/catalog/elektromotory_condor_i_haswing/yakor_elektricheskiy_haswing/',
			'/catalog/elektromotory_condor_i_haswing/elektromotory_condor/',
			'',
			
			'/catalog/avtokholodilniki_kyoda/avtokholodilniki_kyoda_1/',
			'/catalog/avtokholodilniki_kyoda/termoboksy_kyoda_1/',
			'/catalog/avtokholodilniki_kyoda/chekhol_dlya_avtokholodilnika/',
			
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			// $this->j($doc->__toString());
			foreach(pq('.product-list .product-item') as $product_item) {
				// if(pq('.img img', $product_item)->attr('src') == '/upload/nophoto_catalog_section.png' ){
					// continue;
				// }
				$product = [];	
				$product['link'] = $this->site . pq('a.title', $product_item)->attr('href');
				// sleep(1);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$price = pq('.product-page .price .h5');
				$price->find('.discount')->remove();
				$product['price'] = preg_replace('/[\D]/', '', $price->text());
				
				if(!$product['price']) {
				
					$good_doc->unloadDocument();
					continue;
				
				}
				$product['name']  = htmlspecialchars(trim(html_entity_decode(pq('.product-meta [itemprop=name]')->attr('content'))));
				$product['h1'] = $product['name'];
				$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				
				$description = pq('.product-page .text_wrap');
				$description->find('a,img')->remove();
				
				$product['description'] = $description->html();
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.product__page__img .img a') as $img)	{
					
					if(++$count_imgs > 10){
						break;
					}
					
					$product['img'][] = $this->site . pq($img)->attr('href');
				}
				
				if(!count($product['img']) ) {
					$this->j('нет картинок - ' . $product['link'], 0 );
					$good_doc->unloadDocument();
					continue;
				}
				
				// поиск атрибутов
				$props_aliases = [
					'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
					'Вес двигателя, кг'=>'Вес (кг)',
				];
				
				$product['props'] = [];
				
				foreach(pq('.specifications_box .option>.box') as $prop) {
					$prop_name = trim(pq('p>span', $prop)->text());
					$prop_val = trim(pq('.value', $prop)->text());
					if($prop_name == 'Артикул') {
						$product['model'] = $product['sku'] = $prop_val;
						continue;
					}
					if($prop_name == 'Бренд') {
						continue;
					}
					
					if($prop_name == 'Рабочий объем, см3') {
						$prop_val = (int)$prop_val;
					}
					
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					
					$product['props'][] = [$prop_name, $prop_val];
				}
				
				// $this->j($product);
								
				//лодочные моторы condor
				if(strpos($cat_url, '/catalog/lodochnye_motory_condor/2_taktnye_condor/') !== false){
					$product['manufacturer'] = 'CONDOR';
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы двухтактные';
					
				} 
				elseif(strpos($cat_url, '/catalog/lodochnye_motory_condor/4_taktnye_condor/') !== false){
					$product['manufacturer'] = 'CONDOR';
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы четырехтактные';
					
				}
				elseif(strpos($cat_url, '/catalog/lodochnye_motory_condor/vodomyetnye_nasadki_condor/') !== false){
					$product['manufacturer'] = 'CONDOR';
					$product['vendor_category'][] = 'Лодочные моторы@@Водометные насадки';
					
				}
				
				//лодочные моторы SEANOVO				
				if(strpos($cat_url, '/catalog/lodochnye_motory_seanovo/2_taktnye_seanovo/') !== false){
					$product['manufacturer'] = 'SEANOVO';
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы двухтактные';
					
				} 
				elseif(strpos($cat_url, '/catalog/lodochnye_motory_seanovo/4_taktnye_seanovo/') !== false){
					$product['manufacturer'] = 'SEANOVO';
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы четырехтактные';
					
				}
				elseif(strpos($cat_url, '/catalog/lodochnye_motory_seanovo/vodometnye_motory_i_nasadki_seanovo/') !== false){
					$product['manufacturer'] = 'SEANOVO';
					$product['vendor_category'][] = 'Лодочные моторы@@Водометные насадки';
					
				}
				
				// Электромоторы
				if(strpos($cat_url, '/catalog/elektromotory_condor_i_haswing/yakor_elektricheskiy_haswing/') !== false){
					$product['manufacturer'] = 'HASWING';
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы Электромоторы@@Электромоторы ' . $product['manufacturer'];
					
				} 
				elseif(strpos($cat_url, '/catalog/elektromotory_condor_i_haswing/elektromotory_condor/') !== false){
					$product['manufacturer'] = 'CONDOR';
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы Электромоторы@@Электромоторы ' . $product['manufacturer'];
					
				}
				
				
				// Автохолодильники
				if(strpos($cat_url, '/catalog/avtokholodilniki_kyoda/avtokholodilniki_kyoda_1/') !== false){
					$product['manufacturer'] = 'Kyoda';
					$product['vendor_category'][] = 'Автохолодильники@@Автохолодильники ' . $product['manufacturer'];
					
				} 
				elseif(strpos($cat_url, '/catalog/avtokholodilniki_kyoda/termoboksy_kyoda_1/') !== false){
					$product['manufacturer'] = 'Kyoda';
					$product['vendor_category'][] = 'Автохолодильники@@Термобоксы';
					
				}
				elseif(strpos($cat_url, '/catalog/avtokholodilniki_kyoda/chekhol_dlya_avtokholodilnika/') !== false){
					$product['manufacturer'] = 'Kyoda';
					$product['vendor_category'][] = 'Автохолодильники@@Чехлы для автохолодильников';
					
				}
				
				if( !isset($product['vendor_category']) || !count($product['vendor_category']) ) {
					$this->j('Нет категории ' . $product['category'],0);
					$this->j('Нет категории ' . $product['link']);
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
			
		}
		
	}
	
	$Parser = new SeanovoNskParser('seanovo-nsk.ru', 'https://seanovo-nsk.ru');
	
	$Parser->exec();
