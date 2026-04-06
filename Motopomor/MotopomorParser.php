<?php
	
	require '../Parser.php';
	
	class MotopomorParser extends Parser {
		private $props = [];
		
		public function grab(){

			$needle_cats = [
			
			'/buks',
			'/moduli',
			'/x6',
			
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			// $this->j($this->props);
			
		}
		
		private function get_content ($cat_url) {
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			// $this->j(pq($doc)->__toString());
			
			foreach(pq('script') as $script) {
				$arr_result = [];
				if( preg_match('/storepart:\s\'([\d]+)\',/',pq($script)->text(), $arr_result ) ) {
					$storepart = $arr_result[1];
					break;
				}
			}
			$category = trim(pq('.t-title div')->text());
			if(!isset($storepart) ) {
				throw new Exception($cat_url . ' нет переменной $storepart' );
			}
			
			$json_data = json_decode(file_get_contents('https://store.tildacdn.com/api/getproductslist/?storepartuid=' . $storepart), true)['products'];
			
			// $this->j($json_data);
			
			foreach($json_data as $product_item) {
				
				
				$product = [];
				
				$product['link'] = $product_item['url'];
				
				// sleep(1);
				
				$product['manufacturer'] = 'POMOR';
				
				$product['name'] = $product['h1'] = $product['sku'] = $product['model'] = $product_item['title'];
				if(!isset($storepart) ) {
					throw new Exception($cat_url . ' нет переменной $storepart' );
				}
				
				$product['title'] = 'Купить ' . $product['name']  . ' | цена, характеристики, описание, отзывы';
				
				$product['stock'] = 1;
				
				$product['vendor'] = $this->vendor;
				
				$product['price'] =  intval($product_item['price']);
				
				$description_doc = phpQuery::newDocumentHtml($product_item['text']);
				
				foreach(pq('a') as $_a) {
					pq($_a)->attr('rel', 'nofollow');
				}
				
				$description = pq('')->html();
				
				$description_doc->unloadDocument();
				
				$product['description'] =  $description;
				
				$product['short_description'] = '*Цена за минимальную комплектацию без опций. Подробности у менеджера';
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$_images = json_decode($product_item['gallery'], true);
				$count_imgs = 0;
				foreach($_images as $img)	{

					if( ++$count_imgs > 10 ){
						break;
					}
					
					$product['img'][] = $img['img'];
				}
				
				$product['img'] = array_unique($product['img']);
				
				if(!count($product['img']) ) {
					$this->j('нет картинок - ' . $product['link'], 0 );
					// $good_doc->unloadDocument();
					continue;
				}
				// $this->j($product_item);continue;
				
				$product['props'] = [];
				$props = [];
				
				$_props = json_decode($product_item['json_options'],true) ?? [];
				foreach($_props as $key => $prop) {
					$props[$key] = [
					$prop['title'],
					implode(' / ', $prop['values'])
					];
				}	
				$props_aliases = [
				
					'Длина базы' => 'Длина, см',
					'Подвеска' => 'Подвеска',	
					'Мощность двигателя' => 'Мощность мотора, л.с.',

				];
				
				foreach($props as $prop) {
					
					$prop_name = trim($prop[0]);
					$prop_val = trim($prop[1]);
	
					$this->props[] = $prop_name;
					$this->props = array_unique($this->props);
					// continue;
					
					if( !array_key_exists($prop_name, $props_aliases) ) {
						continue;
					}
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					
					if($prop_name == 'Длина, см') {
						$prop_val = floatval($prop_val)/ 10;
					}
					if($prop_name == 'Мощность мотора, л.с.') {
						$prop_val = floatval($prop_val);
					}
					$product['props'][] = [$prop_name, $prop_val];
				}
				// $this->j($product);
				// continue;
				
				switch($category) {
				
					case ('Вездеход POMOR X-6') :
						$product['vendor_category'][] = 'Мототехника@@Вездеходы@@Вездеходы ' . $product['manufacturer'];
						break;
				
					case ('КАТАЛОГ МОТОБУКСИРОВЩИКОВ') :
						$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики ' . $product['manufacturer'] ;
						break;
				
					case ('МОДУЛИ ДЛЯ МОТОБУКСИРОВЩИКОВ') :
						$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики ' . $product['manufacturer'] ;
						break;
				}
								
				if( !isset($product['vendor_category']) || !count($product['vendor_category']) ) {
					$this->j('Нет категории ' . $product['category'],0);
					$this->j('Нет категории ' . $product['link']);
					$this->j($product);
				}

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
	
	$Parser = new MotopomorParser('motopomor.com', 'https://motopomor.com');
	
	$Parser->exec();
