<?php
	
	require '../Parser.php';
	
	class MotolandRussiaParser extends Parser {
		
		public function grab(){

			$needle_cats = [
			
			'/katalog/mototehnika.html',
			
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			// $this->j(pq($doc)->__toString());
			
			foreach(pq('.catalog-items .row.mt-5') as $group_title){
			
				if(trim(pq('.catalog-title span', $group_title)->text()) == 'Архив') {
					pq($group_title)->next()->remove();
					continue;
				}
			
			}
			foreach(pq('.good-wrp .good-title a') as $product_item) {
				$product = [];
				
				$product['link'] = $this->site . '/' . pq($product_item)->attr('href');
				
				sleep(1);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				// $price = intval(pq('meta[itemprop="price"]')->attr('content'));
				
				// $product['price'] = preg_replace('/[\D]/', '', $price);
				
				// if(!$product['price']) {
					// $this->j('нет цены - ' . $product['link']);
					// $good_doc->unloadDocument();
					// continue;
				
				// }
				
				
				$product['manufacturer'] = 'MotoLand';
				
				$category = trim(str_replace('Каталог / ', '', pq('nav.product-scroll a.catalog-link')->text()));
				
				// $product['stock_status'] = pq('.pcard-stock')->hasClass('empty')? 6 : 7;
				
				// $product['stock'] = $product['stock_status'] == 7 ? 1 : 0;
				
				$product['vendor'] = $this->vendor;
				
				$description = pq('.overview-text p');
				
				$product['description'] = $description;
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.view3d a.Magic360') as $img)	{

					if( ++$count_imgs > 10 ){
						break;
					}
					
					$product['img'][] = $this->site . pq($img)->attr('href');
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
					'Объем двигателя, куб.см'=>'Рабочий объём двигателя, см3',
					'Вес самой лодки, кг'=>'Вес (кг)',
					'Сухой вес, кг'=>'Вес (кг)',
					'Вес, кг'=>'Вес (кг)',
					'Полная масса, кг'=>'Вес (кг)',
					'Вес:'=>'Вес (кг)',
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
				
				$_props = pq('table.chars-table .prm');
				foreach($_props as $key => $prop) {
					$props[$key] = [
					pq($prop)->find('.char-option')->text(),
					pq($prop)->find('.char-val')->text()
					];
				}
				
				$product['engine_type'] = null;
				
				// объем двигателя
				if($engine_vol = intval(pq('.extra-char:eq(0) .value')->text())) {
					
					$product['props'][] = ['Рабочий объём двигателя, см3', $engine_vol];
					
				}
				
				// мощность
				if($max_power = intval(pq('.extra-char:eq(1) .value')->text())) {
					
					$product['props'][] = ['Мощность мотора, л.с.', $max_power];
					
				}
				
				foreach($props as $prop) {
					
					$prop_name = preg_replace('/:$/', '', trim($prop[0]));
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					$prop_val = trim($prop[1]);
					// if($prop_name == 'Тип двигателя/охлаждение') {
						// list($engine_type, $cooling_type) = explode('/', $prop_val);
						// $product['props'][]  = ['Тип двигателя', $engine_type];
						// $product['props'][]  = ['Охлаждение', $cooling_type];
						// $product['engine_type'] = $engine_type;
						// continue;
					// }
					
					// if($prop_name == 'Код товара') {
						// $product['sku'] = $product['model'] = $prop_val;
					// }
					// if($prop_name == 'Тип') {
						// $category = $prop_val;
						// continue;
					// }
					// if($prop_name == 'Бренд') {
						// continue;
					// }
					// if($prop_name == 'Зажигание') {
						// $product['engine'] = $prop_val;
					// }
					$product['props'][] = [$prop_name, $prop_val];
				}
				
				// $this->j($product);continue;
				
				$product['model'] = $product['sku'] = trim(pq('h1.h1')->text());
				
				switch($category) {
				
					case ('Скутеры') :
						$product['vendor_category'][] = 'Мотоциклы и скутеры@@Скутеры@@Скутеры ' . $product['manufacturer'];
						$product['name'] = 'Скутер ' . strtolower($product['manufacturer']) . ' ' . $product['sku'];
						break;
				
					case ('Дорожные мотоциклы') :
						$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Мотоциклы ' . $product['manufacturer'];
						$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Дорожные';
						$product['name'] = 'Мотоцикл ' . strtolower($product['manufacturer']) . ' ' . $product['sku'];
						break;				
					case ('Эндуро') :
						$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Эндуро';
						$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Мотоциклы ' . $product['manufacturer'];
						$product['name'] = 'Мотоцикл ' . strtolower($product['manufacturer']) . ' ' . $product['sku'];
						break;	
					case ('Кросс') :
						$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Кроссовые';
						$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Мотоциклы ' . $product['manufacturer'];
						$product['name'] = 'Мотоцикл ' . strtolower($product['manufacturer']) . ' ' . $product['sku'];
						break;
				
					case ('Питбайки') :
						$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Питбайки';
						$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Мотоциклы ' . $product['manufacturer'];
						$product['name'] = 'Мотоцикл ' . strtolower($product['manufacturer']) . ' ' . $product['sku'];
						break;
				
					case ('Мопеды') :
						$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Мопеды';
						$product['vendor_category'][] = 'Мотоциклы и скутеры@@Мотоциклы@@Мотоциклы ' . $product['manufacturer'];
						$product['name'] = 'Мопед ' . strtolower($product['manufacturer']) . ' ' . $product['sku'];
						break;
				
					case ('Электротехника') :
						$tmp_name = $product['sku'];
						$tmp = explode(' ', trim(str_replace('Электровелосипед', '', $product['sku'])));
						$product['manufacturer'] = array_shift($tmp);
						$product['model'] = $product['sku'] = implode(' ', $tmp);
						$product['vendor_category'][] = 'Электротранспорт@@Электровелосипеды@@Электровелосипеды ' . $product['manufacturer'];
						$product['name'] = $tmp_name;						
						break;
				
				}
				
				$product['h1'] = $product['name'];
				
				if(!count($product['vendor_category'])) {
					$this->j('Нет категории у ' . $product['link']);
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
	
	$Parser = new MotolandRussiaParser('motoland-russia.ru', 'https://motoland-russia.ru');
	
	$Parser->exec();
