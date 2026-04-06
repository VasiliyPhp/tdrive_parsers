<?php
	
	require '../Parser.php';
	
	class TehmarParser extends Parser {
		
		public function grab(){

			$needle_cats = [
			
			'/product-category/vezdehody',
			'/product-category/snegohody',
			'/product-category/motobuksirovshiki',
			
			];
			
			foreach($needle_cats as $cat) {
				
				sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			// $this->j(pq($doc)->__toString());
			
			foreach(pq('a.woocommerce-loop-product__link') as $product_item) {
				
				$product = [];
				
				$product['link'] = pq($product_item)->attr('href');
				
				sleep(1);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$product['manufacturer'] = 'Вепс';
				
				pq('.summary.entry-summary')->find('.woocommerce-Price-currencySymbol, del')->remove();
				
				$price = intval(preg_replace('/[\D]/', '', pq('.summary.entry-summary .woocommerce-Price-amount')->text()));
				
				$product['price'] = $price;
				
				$product['name']= $product['model'] = $product['sku'] = trim(pq('h1.product_title')->text());
				
				$product['stock'] = 1;
				
				$product['vendor'] = $this->vendor;
				
				$description = pq('.shorttext')->html();
				
				$product['description'] = $description;
				
				$product['short_description'] = pq('.woocommerce-product-details__short-description')->length ? pq('.woocommerce-product-details__short-description')->text() : pq('span.opistovar')->html();
				
				$product = array_map('trim', $product);
								
				$product['img'] = [];
					
				$count_imgs = 0;
				foreach(pq('.woocommerce-product-gallery__image a') as $img)	{

					if( ++$count_imgs > 10 ){
						break;
					}
					
					$product['img'][] = str_replace(' ', '%20', pq($img)->attr('href'));
				}
				
				$product['img'] = array_unique($product['img']);
				
				// $this->j($product);continue;
				
				if(!count($product['img']) ) {
					$this->j('нет картинок - ' . $product['link'], 0 );
					$good_doc->unloadDocument();
					continue;
				}
				
				// поиск атрибутов
				$props_aliases = [
					'Вес самой лодки, кг'=>'Вес (кг)',
					'Вес'=>'Вес (кг)',
					'Вес, (кг)'=>'Вес (кг)',
					'Вес, кг'=>'Вес (кг)',
					'Высота транца, (мм)'=>'Высота транца, мм',
					'Запуск'=>'Запуск двигателя',
					'Кол-во цилиндров'=>'Количество цилиндров',
					'Кол-во цилиндров, шт.'=>'Количество цилиндров',
					'Макс. обороты'=>'Максимальные обороты двигателя, об/мин',
					'Максимальная мощность мотора, л.с'=>'Мощность мотора, л.с.', // для лодок
					'Максимальная мощность, л.с. (кВт)'=>'Мощность мотора, л.с.', // для лодок
					'Максимальное количество оборотов'=>'Максимальные обороты двигателя, об/мин',
					'Максимальные обороты двигателя, (об/мин)'=>'Максимальные обороты двигателя, об/мин',
					'Максимальные обороты об/мин'=>'Максимальные обороты двигателя, об/мин',
					'Максимальные обороты, об/мин'=>'Максимальные обороты двигателя, об/мин',
					'Мощность двигателя, (кВт/л.с.)'=>'Мощность мотора, л.с.',
					'Мощность'=>'Мощность мотора, л.с.',
					'Мощность двигателя, л.с.'=>'Мощность мотора, л.с.',
					'Мощность, л.с'=>'Мощность мотора, л.с.',
					'Мощность двигателя, лс'=>'Мощность мотора, л.с.',
					'Мощность, л.с./кВт'=>'Мощность мотора, л.с.',
					'Объем двигателя'=>'Рабочий объём двигателя, см3',
					'Рабочий объем двигателя, см3'=>'Рабочий объём двигателя, см3',
					'Объем двигателя, куб.см'=>'Рабочий объём двигателя, см3',
					'Объём цилиндров рабочий, см. куб.'=>'Рабочий объём двигателя, см3',
					'Объём, см.куб'=>'Рабочий объём двигателя, см3',
					'Полная масса, кг'=>'Вес (кг)',
					'Масса, кг'=>'Вес (кг)',
					'Рабочий объем двигателя, (см³).'=>'Рабочий объём двигателя, см3',
					'Рабочий объем, куб.см'=>'Рабочий объём двигателя, см3',
					'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
					'Система зажигания'=>'Зажигание',
					'Система запуска'=>'Запуск двигателя',
					'Система охлаждения'=>'Охлаждение',
					'Сухой вес, кг'=>'Вес (кг)',
					'Тип запуска'=>'Запуск двигателя',
					'Тип системы зажигания'=>'Зажигание',
					'Тип управления'=>'Система управления',
					'Управление'=>'Система управления',
					'Длина'=>'Длина (мм)',
					'Высота'=>'Высота (мм)',
					'Ширина'=>'Ширина (мм)',
					'Грузоподъемность'=>'Грузоподъемность, кг',
					'Ширина гусеницы'=>'Ширина гусеницы (мм)',
					'Ширина гусеницы, мм'=>'Ширина гусеницы (мм)',
					'Длина гусеницы'=>'Длина гусеницы (мм)',
					'Длина лыжи'=>'Длина лыжи (мм)',
					'Ширина лыжи'=>'Ширина лыжи (мм)',
					'Скорость'=>'Макс. скорость, км/ч',
					'Топливный бак'=>'Топливный бак (л)',
				];
				
				$product['props'] = [];
				$props = [];
				
				$_props = pq('#tab-description table tr');
				foreach($_props as $key => $prop) {
					$props[$key] = [
					pq($prop)->find('td:eq(0)')->text(),
					pq($prop)->find('td:eq(1)')->text()
					];
				}	
				
				foreach($props as $prop) {
					
					$prop_name = trim($prop[0]);
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					$prop_val = trim($prop[1]);
					$prop_val = preg_replace('/\s(мм|л|кг|км\/час|см2)$/', '', $prop_val);
					
					if($prop_name == 'Мощность мотора, л.с.') {
						$product['max_power'] = $prop_val;
						// continue;
					}
					if($prop_name == 'Ширина гусеницы (мм)') {
						$product['width_gus'] = $prop_val;
					}
					// if(in_array( $prop_name, ['Грузоподъемность', 'Вес (кг)'])) {
						// $prop_val = str_replace(' (кг|л)', '', $prop_val);
						// continue;
					// }
					if($prop_name == 'Модификация') {
						continue;
					}
					$product['props'][] = [$prop_name, $prop_val];
				}
				
				$category = trim(pq('#breadcrumbs a:last')->text());
				
				switch($category) {
				
					case ('Снегоходы') :
						$product['vendor_category'][] = 'Снегоходы@@Снегоходы ' . $product['manufacturer'];
						
						break;
				
					case ('Мотобуксировщики') :
						$product['price'] += 5000;
						$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики ' . $product['manufacturer'] ;
						
						if(isset($product['max_power']) && $product['max_power'] == 15 ) {
							$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики 15 л.с.';
						}
					
						if(isset($product['width_gus']) && $product['width_gus'] == 500 ) {
							$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики 500мм';
						}
					
						break;
				
					case ('Вездеходы') :
						$product['vendor_category'][] = 'Мототехника@@Вездеходы@@Вездеходы ' . $product['manufacturer'];break;
				}
				if(!count($product['vendor_category'])) {
					// $this->j($product,0);
					$this->j('Нет категории у ' . $product['link']);
				}
				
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
	
	$Parser = new TehmarParser('tehmar.ru', 'https://tehmar.ru');
	
	$Parser->exec();
