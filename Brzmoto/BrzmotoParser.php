<?php

	require '../Parser.php';
	
	class BrzmotoParser extends Parser {
		private $props = [];
		public function grab(){

			$needle_cats = [
			
			'/katalog/seriya-x23/',
			'/katalog/seriya-x24/',
			'/katalog/seriya-x24-be/',
			'/katalog/seriya-x23-be/',
			'/katalog/seriya-sx/',
			'/katalog/seriya-h/',
			'/katalog/seriya-z/',
			
			];
			
			$doc = phpQuery::newDocumentHtml(file_get_contents($this->site));
			// echo pq('.menu-nav-items ul.series-menu li a');die;
			foreach(pq('.menu-nav-items ul.series-menu li a') as $cat) {
				
				$data_id = pq($cat)->attr('data-id');
				
				$this->get_content($data_id);
			}
			$doc->unloadDocument();
			// $this->j($this->props);
			
		}
		
		private function get_content ($data_id) {
			// $this->j('категория ' . $cat_url, 0);
			
			$html = $this->file_get_contents($data_id);
			// echo $html; die;
			$doc = phpQuery::newDocument($html);
			
			// $has_subcats = pq('.product-category-item li a')->length;
			// foreach(pq('.product-category-item li a') as $cat_item) {
				// $href = pq($cat_item)->attr('href');
				// $this->get_content( $this->site . '/' . $href );
				
			// }
			
			// if( $has_subcats ) {
				// return;
			// }
			
			foreach(pq('.product-category-item li a') as $product_item) {
				
				$product = [];
				pq('.product-card-footer .btn-fast-buy', $product_item)->remove();
				$product['link'] = $this->site . '/' . pq($product_item)->attr('href');
				$this->j($product['link'], 0);
				// sleep(1);
				// echo pq('.breadcrumbs__list .breadcrumbs__item:last'); die;
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				pq('.price-block .oldprice')->remove();
				$price = intval(preg_replace('/\D/', '', pq('.price-block')->text()));
				
				$product['price'] = $price;
				
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'], 0);
					$good_doc->unloadDocument();
					continue;
				
				}
				
				$product['name'] = trim(pq('.breadcrumbs .breadcrumbs-item:last')->remove()->text());
				$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | Цена, характеристики, описание, отзывы';
				$product['h1'] = $product['name'];
				$type = trim(pq('.breadcrumbs .breadcrumbs-item:last')->remove()->text());
				$category = trim(pq('.breadcrumbs .breadcrumbs-item:last')->remove()->text());
				// if( strpos($category, 'серия') === false ) {
					if( $type == 'Питбайки' ) {
						$is_pitbaik = true;
					}
				// }
				
				
				$product['manufacturer'] = 'BRZMOTO';
				
				$product['vendor'] = $this->vendor;
				
				$description = pq('.info_product');
				
				$char_tables = '<table><thead><tr><th colspan=2 >Технические характеристики</th></tr></thead>';
				foreach( pq('.char .value-char') as $char_group ) {
					$char_tables .= "<tr>";
					$char_tables .= "<td>" . pq('.caption', $char_group)->html() . "</td>";
					$char_tables .= "<td>" . pq('.value', $char_group)->html() . "</td>";
					$char_tables .= "</tr>";
				}
				$char_tables .= '</table>';
				$product['description'] = $description->html() . $char_tables;
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.swiper-wrapper a') as $img)	{

					
					$product['img'][] = $this->site . pq($img)->attr('href');
					$product['img'] = array_unique($product['img']);
					if( ++$count_imgs > 10 ){
						break;
					}
				}
				
				
				if(!count($product['img'])) {
					$this->j('нет картинки - ' . $product['link'], 0);
					$good_doc->unloadDocument();
					continue;
				}
				$product['category'] = $category;
				$product['is_pitbaik'] = isset($is_pitbaik);
				// $this->j($product);continue;
				// поиск атрибутов
				$props_aliases = [
					
					'Мощность двигателя' => 'Мощность мотора, л.с.',
					'Мощьность двигателя' => 'Мощность мотора, л.с.',
					'Вес в упаковке' => 'Вес (кг)',
					'Кубатура' => 'Рабочий объём двигателя, см3',
				];
				
				$product['props'] = [];
				$props = [];
				
				$_props = pq('.char .value-char');
				
				foreach($_props as $key => $prop) {
					$props[$key] = [
					pq($prop)->find('.caption')->text(),
					pq($prop)->find('.value')->text()
					];
				}
				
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
					
					if( $prop_name == 'Мощность мотора, л.с.' ) {
						$prop_val = floatval(str_replace(',', '.', preg_replace('/.+\((.+)\).+/', '$1' , $prop_val ) ) );
						// $prop_val = preg_replace('//', '' , $prop_val);
					}
					
					if( in_array($prop_name, ['Высота по седлу (мм)', 'Рост (см)', 'Рабочий объём двигателя, см3', 'Колесная база, мм', 'Топливный бак, л', 'Мощность мотора, л.с.', 'Вес (кг)'] ) ) {
						$prop_val = floatval(preg_replace('/ \D+$/', '', $prop_val));
					}
					$product['props'][$prop_name] = [$prop_name, $prop_val];
				}
				
				// $this->j($product);
				// continue;
					
				
				if( isset($category) ) {
					$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Мотоциклы ' . $product['manufacturer'] . '@@' . $category;
				}
				else {
					$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Мотоциклы ' . $product['manufacturer'];
				}
			
				if ( $product['is_pitbaik'] ) {
					$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Питбайки';
					$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Мотоциклы ' . $product['manufacturer'] . '@@Питбайки';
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
		
		protected function file_get_contents( $data_id ) {
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, $this->site . '/ajax/');
			curl_setopt($ch, CURLOPT_HTTPHEADER, array("X-Requested-With: XMLHttpRequest", "Content-Type: application/x-www-form-urlencoded; charset=UTF-8"));
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
			curl_setopt($ch, CURLOPT_POST, 1);
			curl_setopt($ch, CURLOPT_POSTFIELDS, 'action=get-series-products&id=' . $data_id);
			curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
			$output = curl_exec($ch);
			curl_close($ch);
			return $output;
		}
		
	}
	
	$Parser = new BrzmotoParser('brzmoto.ru', 'https://brzmoto.ru');
	
	$Parser->exec();
