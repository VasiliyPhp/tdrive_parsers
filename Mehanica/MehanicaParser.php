<?php
	
	require '../Parser.php';
	
	class MehanicaParser extends Parser {
		
		public function grab(){
			
			$needle_cats = [
			
			'/catalog/pricepy',
			'/catalog/farkopy',
			
			];
			
			foreach($needle_cats as $cat) {
				
				$cat_doc = phpQuery::newDocumentHtml(file_get_contents($this->site . $cat));
				$_needle_cats = [];
				foreach ( pq('.page-cat-nav li:not(".active")') as $subcat ) {
					$_needle_cats[] = pq('a', $subcat)->attr('href');
				}
				// $this->j($_needle_cats);
				$cat_doc->unloadDocument();
				foreach($_needle_cats as $_cat) {
					$this->get_content($_cat);
				}
			}
			
		}
		
		function get_content($cat_url) {
				
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			// $this->j($doc->__toString());
			foreach(pq('.inner-content .catalog-items .catalog-item') as $product_item) {
				$product_url = pq(' > a', $product_item)->attr('href');
			// $this->j($doc->__toString());
				// if(pq('.item-img img', $product_item)->attr('src') == '/img/nophoto_small.jpg' ){
					// $this->j($product['link'] . ' нет картинки', 0);
					// continue;
				// }
				$this->get_content_product($product_url);
			}
			// j('ищем другую страницу',0);
			$next_page = $doc->find('.pager>li.next a');
			if($next_page->length){
				$href = $this->site . $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
		}
		
		private function get_content_product ($product_url, $is_offer = false) {
				if($is_offer) {
					$this->j('Модификация ' . $product_url, 0);
				} else {
					$this->j($product_url, 0);
				}
				// sleep(1);
				$doc = phpQuery::newDocumentHtml(file_get_contents($product_url));
				$offers = pq('#offer-select option[value]');
				if($offers->length && !$is_offer) {
					foreach ( $offers as $offer ) {
						$this->get_content_product(pq($offer)->attr('value'), true);
					}
					$doc->unloadDocument();
					return;
				}
				$product = [];	
				$product['link'] = $product_url;
				
				$price = pq('.product-main-info .item-price');
				$price->find('.old-price,.rub')->remove();
				$product['price'] = intval(preg_replace('/[\D]/', '', $price->text()));
				
				if(!$product['price']) {
					$this->j('Нет цены ' . $product['link'], 0);
					$product['short_description'] = '*цену уточняйте по телефону';
					// $good_doc->unloadDocument();
					// continue;
				
				}

				// $product['name'] = preg_replace('/\w+"([^"])+"/', '$1', pq('#chars h3')->text());
				$product['name'] = preg_replace('/Характеристики модели "([^"]+)"/', '$1', pq('#chars h3')->text());
				// $product['name']  = html_entity_decode(pq('.product-info h1')->text());
				$product['h1'] = $product['name'];
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				
				$product['model'] = $product['sku'] = trim(str_replace('Артикул: ', '', pq('.product-main-info .product-code span')));
				$description = pq('.description-block .text-concate');
				
				$product['description'] = $description->html();
				
				$product = array_map('trim', $product);
				
				$category = trim(pq('.breadcrumb li a:last')->text());
				// $this->j($product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.gallery-slide a.fancybox-gallery') as $img)	{
					
					if(++$count_imgs > 10){
						break;
					}
					
					$product['img'][] = pq($img)->attr('href');
				}
				
				// $this->j($product);
				
				// поиск атрибутов
				$props_aliases = [
					'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
					'Вес двигателя, кг'=>'Вес (кг)',
				];
				
				$product['props'] = [];
				
				foreach(pq('#chars table.table tr') as $prop) {
					$prop_name = trim(pq('td:eq(0)', $prop)->text());
					$prop_val = trim(pq('td:eq(1)', $prop)->text());
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					if($prop_name == 'Бренд') {
						$product['manufacturer'] = $prop_val;
						continue;
					}
					if($prop_name == 'Масса снаряженного прицепа') {
						$product['manufacturer'] = $prop_val;
						continue;
					}
					
					
					$product['props'][$prop_name] = [$prop_name, $prop_val];
				}
				
				// $this->j($product);
								
				// прицепы
				if(strpos($product_url, 'catalog/pricepy') !== false)  {
					if(isset($product['manufacturer'] )) {
						if($product['manufacturer']  == 'ССТ') {
							$product['vendor_category'][] = 'Прицепы и фаркопы@@Прицепы@@Прицепы ССТ, Саранск';
						} else {
							if(strpos($product['manufacturer'], 'прицепы') !== false) {
								$product['vendor_category'][] = 'Прицепы и фаркопы@@Прицепы@@' . $product['manufacturer'];
							} else {
								$product['vendor_category'][] = 'Прицепы и фаркопы@@Прицепы@@Прицепы ' . $product['manufacturer'];
							}
						}
					}
					if(isset($product['props']['Назначение прицепа'])) {
						$product['vendor_category'][] = 'Прицепы и фаркопы@@Прицепы@@' . $product['props']['Назначение прицепа'][1];
					}
					if(isset($product['props']['Количество осей']) && $product['props']['Количество осей'][1] == 'Двухосный') {
						$product['vendor_category'][] = 'Прицепы и фаркопы@@Прицепы@@Прицепы двухосные';
					}
					if(!isset($product['vendor_category']) or !count($product['vendor_category']) ) {
						$product['vendor_category'][] = 'Прицепы и фаркопы@@Прицепы';
					}
					
				}  // фаркопы
				else {
					if(in_array($category, ['Oris-Bosal', 'Leader Plus'])) {
						$product['manufacturer'] = $category;
					}
					if(isset($product['props']['Марка автомобиля']) ) {
						foreach(explode(', ', $product['props']['Марка автомобиля'][1]) as $far) {
							$product['vendor_category'][] = 'Прицепы и фаркопы@@Фаркопы@@' . $far;
						}
					}
					if(!isset($product['vendor_category']) or !count($product['vendor_category']) ) {
						$product['vendor_category'][] = 'Прицепы и фаркопы@@Фаркопы';
					}
				}
				// $this->j($product);
				
				$doc->unloadDocument();
				$goods = [];
				if(file_exists(static::CACHE_FILE)){
					$goods = unserialize(file_get_contents(static::CACHE_FILE));
				}
				
				$goods[] = $product;
				file_put_contents(static::CACHE_FILE, serialize($goods));
				// return;
			}
			
		
	}
	
	$Parser = new MehanicaParser('mehanica.com', 'https://www.mehanica.com');
	
	$Parser->exec();
