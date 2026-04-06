<?php
	
	require '../Parser.php';
	
	class ToyamaMarineParser extends Parser {
		
		public function grab(){

			$needle_cats = [
			
			'/product-category/engines',
			
			];
			
			foreach($needle_cats as $cat) {
				
				sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			// $this->j(pq($doc)->__toString());
			
			foreach(pq('.products a.button-more') as $product_item) {
				
				$product = [];
				
				$product['link'] = pq($product_item)->attr('href');
				
				sleep(1);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$price = pq('.us-price-actual')->text();
				
				$product['price'] = preg_replace('/[\D]/', '', $price);
				
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link']);
					$good_doc->unloadDocument();
					continue;
				
				}
				
				
				$product['manufacturer'] = 'Toyama';
				$product['model'] = pq('h1.us-main-shop-title')->text();
				$product['name'] = 'Мотор лодочный ' . $product['manufacturer'] . ' ' . $product['model'];
				$product['h1'] = $product['name'];
				
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
								
				$product['description'] = '';
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.us-product-left .thumbnails .thumbnail img') as $img)	{

					if( ++$count_imgs > 10 ){
						break;
					}
					
					$product['img'][] = pq($img)->attr('src');
				}
				
				$product['img'] = array_unique($product['img']);
				
				if(!count($product['img']) ) {
					$this->j('нет картинок - ' . $product['link'], 0 );
					$good_doc->unloadDocument();
					continue;
				}
				
				// поиск атрибутов
				$props_aliases = [
					'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
					'Объем двигателя'=>'Рабочий объём двигателя, см3',
					'Рабочий объем, куб.см'=>'Рабочий объём двигателя, см3',
					'Объём, см.куб'=>'Рабочий объём двигателя, см3',
					'Объём цилиндров рабочий, см. куб.'=>'Рабочий объём двигателя, см3',
					'Рабочий объем двигателя, (см³).'=>'Рабочий объём двигателя, см3',
					'Вес самой лодки, кг'=>'Вес (кг)',
					'Сухой вес, кг'=>'Вес (кг)',
					'Вес, кг'=>'Вес (кг)',
					'Полная масса, кг'=>'Вес (кг)',
					'Вес'=>'Вес (кг)',
					'Вес, (кг)'=>'Вес (кг)',
					'Система охлаждения'=>'Охлаждение',
					'Система запуска'=>'Запуск двигателя',
					'Запуск'=>'Запуск двигателя',
					'Тип запуска'=>'Запуск двигателя',
					'Тип системы зажигания'=>'Зажигание',
					'Система зажигания'=>'Зажигание',
					'Кол-во цилиндров'=>'Количество цилиндров',
					'Кол-во цилиндров, шт.'=>'Количество цилиндров',
					'Максимальные обороты об/мин'=>'Максимальные обороты двигателя, об/мин',
					'Максимальные обороты, об/мин'=>'Максимальные обороты двигателя, об/мин',
					'Максимальное количество оборотов'=>'Максимальные обороты двигателя, об/мин',
					'Макс. обороты'=>'Максимальные обороты двигателя, об/мин',
					'Максимальные обороты двигателя, (об/мин)'=>'Максимальные обороты двигателя, об/мин',
					'Максимальная мощность, л.с. (кВт)'=>'Мощность мотора, л.с.', // для лодок
					'Максимальная мощность мотора, л.с'=>'Мощность мотора, л.с.', // для лодок
					'Мощность, л.с./кВт'=>'Мощность мотора, л.с.',
					'Мощность'=>'Мощность мотора, л.с.',
					'Мощность, л.с'=>'Мощность мотора, л.с.',
					'Мощность двигателя, (кВт/л.с.)'=>'Мощность мотора, л.с.',
					'Управление'=>'Система управления',
					'Тип управления'=>'Система управления',
					'Высота транца, (мм)'=>'Высота транца, мм',
				];
				
				$product['props'] = [];
				$props = [];
				
				$_props = pq('.us-product-attr-item');
				foreach($_props as $key => $prop) {
					$props[$key] = [
					pq($prop)->find('span:eq(0)')->text(),
					pq($prop)->find('span:eq(1)')->text()
					];
				}
				
				$product['engine_type'] = null;
				foreach($props as $prop) {
					
					$prop_name = trim($prop[0]);
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					$prop_val = trim($prop[1]);
					if($prop_name == 'Тип двигателя/охлаждение') {
						list($engine_type, $cooling_type) = explode('/', $prop_val);
						$product['props'][]  = ['Тип двигателя', $engine_type];
						$product['props'][]  = ['Охлаждение', $cooling_type];
						$product['engine_type'] = $engine_type;
						continue;
					}
					
					if($prop_name == 'Мощность мотора, л.с.') {
						list($null, $prop_val) = explode('/', $prop_val);
						$product['max_power'] = $prop_val;
					}
					if($prop_name == 'Зажигание') {
						$product['engine'] = $prop_val;
					}
					$product['props'][] = [$prop_name, $prop_val];
				}
				
				// $this->j($product);continue;
								
				$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
				
				switch($product['engine_type']) {
					
					case ('4-тактный') :
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы четырехтактные';
						break;
				
					case ('2-тактный') :
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы двухтактные';
						break;
				
				}
				
				if(isset($product['engine']) && $product['engine'] == 'CDI-микрокомпьютер') {
					$product['vendor_category'][] = 'Лодочные моторы@@Инжекторные моторы (EFI)';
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
	
	$Parser = new ToyamaMarineParser('toyama-marine.ru', 'https://www.toyama-marine.ru');
	
	$Parser->exec();
