<?php
	
	require '../vendor/JSON.php';
	require '../Parser.php';
	
	class WyatboatParser extends Parser {
		
		public function grab(){
			
			$doc = phpQuery::newDocumentHtml(file_get_contents($this->site));
			
			$_needle_cats = [];
			foreach(pq('.nav.menu.mod-list>li') as $nc) {
				if( trim(pq('a', $nc)->attr('href')) == '/catalog' ) {
					foreach(pq('>ul>li>a', $nc) as $_nc) {
						if( pq($_nc)->text() == 'Лодки в наличии' ) {
							continue;
						}
						$_needle_cats[] = pq($_nc)->attr('href');						
					}
					break;
				}
			}
			$doc->unloadDocument();
			$_needle_cats[] = '/oborudovanie';
			// $this->j($_needle_cats);
			foreach($_needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			
			foreach(pq('.catalog-items .catalog-item>a') as $link) {

				// sleep(1);
				
				$product = [];	
				$product['link']  = $this->site . pq($link)->attr('href');	
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());

				// $price = pq('.summary-inner p.price');
				// $price->find('del')->remove();
				// $price->find('.woocommerce-Price-currencySymbol')->remove();
				$price = intval(preg_replace('/(&nbsp;|\s)/', '', pq('.head-product span.price-order')->text()));
				
				$product['price'] = $price;
				// $this->j($product);
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link']);
					$good_doc->unloadDocument();
					continue;
				
				}
				
				$product['name']  = trim(pq('.title-product h1')->text());
				$product['h1'] = $product['name'];
	
				$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
			
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				$product['manufacturer'] = 'Wyatboat';
				
				$description = pq('#descnav');
				
				$product['description'] = $description->html();
				$product['description'] .= pq('.property-anm')->html();
				
				// $product['short_description'] = pq('.woocommerce-product-details__short-description p')->text();
				
				// if(pq('#tab-wd_custom_tab')->length) {
					// $product['description'] .= '<h3>Комплектация</h3>';
					// $product['description'] .= pq('#tab-wd_custom_tab ul')->html();
				// }
				
				$product['category'] = $category = trim(pq('.breadcrumbs [itemprop="itemListElement"]>a:last')->text());
				
				$product = array_map('trim', $product);
				// $this->j($product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('#fotoAlbom a') as $key=>$img)	{
					if ( $key == 1 ) {
						continue;
					}
					if(++$count_imgs > 10){
						break;
					}
					
					$product['img'][] = pq($img)->attr('href');
				}
				
				// $this->j($product);continue;
				
				// поиск атрибутов
				$props_aliases = [
					'Тип дна'=>'Тип днища',
					'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
					'Масса лодки с оборудованием и снабжением (без мотора)'=>'Вес (кг)',
					'Вес, кг'=>'Вес (кг)',
					'Вес лодки, кг'=>'Вес (кг)',
					'Вес лодки (кг)'=>'Вес (кг)',
					'Длина габаритная'=>'Длина, см',
					'Длина лодки (см)'=>'Длина, см',
					'Длина, м'=>'Длина, см',
					'Длина кокпита, м'=>'Длина кокпита, см',
					'Ширина кокпита, м'=>'Ширина кокпита, см',
					'Ширина габаритная'=>'Ширина, см',
					'Ширина лодки (см)'=>'Ширина, см',
					'Ширина, м'=>'Ширина, см',
					'Max мощность мотора, л.с.'=>'Мощность мотора, л.с.',
					'Максимальная допустимая мощность мотора'=>'Мощность мотора, л.с.',
					'Мощность мотора (л.с.)'=>'Мощность мотора, л.с.',
					'Мощность (л.с.)'=>'Мощность мотора, л.с.',
					'Объем (куб. см)'=>'Рабочий объём двигателя, см3',
					'Грузоподъемность, кг'=>'Грузоподъемность, кг',
					'Пассажировместимость'=>'Пассажировместимость',
					// ''=>'',
					// ''=>'',
					// ''=>'',
					// ''=>'',
					// ''=>'',
					
				];
				
				$product['props'] = [];
				
				foreach(pq('.property-anm p') as $prop) {
					$aProp = explode('-', trim(pq($prop)->text()));
					if(!isset($aProp[1])) {
						continue;
					}
					$prop_name = trim($aProp[0]);
					$prop_val = trim($aProp[1]);
					if(!isset($aProp[1]) ){
						$this->j($product);
					}
					if( !array_key_exists($prop_name, $props_aliases) ) {
						continue;
					}
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					
					if($prop_name == 'Модель лодки') {
						$product['model'] = $product['sku'] = $prop_val;
						continue;
					}
					
					if($prop_name == 'Мощность мотора, л.с.') {
						$prop_val =  intval($prop_val);
					}
					if($prop_name == 'Пассажировместимость') {
						$prop_val =  intval($prop_val);
					}
					if($prop_name == 'Грузоподъемность, кг') {
						$prop_val =  intval($prop_val);
					}
					if($prop_name == 'Вес (кг)') {
						$prop_val =  intval($prop_val);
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
					
					$product['props'][$prop_name] = [$prop_name, $prop_val];
				}
				// $this->j($product);continue;
				$col_props = array_column($product['props'], 1, 0);
				$vendor_category = 'Лодки и катера@@Катера и алюминиевые лодки';
				
				if ( $category == 'Оборудование' ) {
					$product['vendor_category'][] = $vendor_category . '@@Дополнительное оборудование для катеров ' . $product['manufacturer'];
				}
				elseif ( $category == 'Катамараны' ) {
					$product['vendor_category'][] = 'Лодки и катера@@Катамараны';
				}
				else {
					$product['vendor_category'][] = $vendor_category . '@@Катера и лодки ' . $product['manufacturer'];
					if(isset($product['category']) ) {
						$product['vendor_category'][] = $vendor_category . '@@' . str_replace('C', 'С', $product['category']);
					}
				}
								
				// $this->j($product);
				
				if( !isset($product['vendor_category']) || !count($product['vendor_category']) ) {
					$this->j('Нет категории ' . $product['category'],0);
					$this->j('Нет категории ' . $product['link']);
					$this->j($product);
				}
				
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
	
	$Parser = new WyatboatParser('wyatboat.com', 'https://wyatboat.com');
	
	$Parser->exec();
