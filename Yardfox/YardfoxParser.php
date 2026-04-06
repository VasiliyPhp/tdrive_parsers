<?php
	
	require '../Parser.php';
	
	class YardfoxParser extends Parser {
		
		public function grab(){
			
			$cat_doc = phpQuery::newDocumentHtml(file_get_contents($this->site . '/katalog/'));
			
			$needle_cats = [];
			foreach( pq('.grid-category a') as $cat ){
				if( strpos( pq($cat)->attr('href'), '/katalog/aksessuary/') !== false ) {
					continue;
				}
				$needle_cats[] = pq($cat)->attr('href');
			}
			
			$cat_doc->unloadDocument();
			// $this->j($needle_cats);
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			
			// ищем есть ли подкатегории
			$cats = pq('.grid-category a');
			if( $cats->length ) {
				$needle_cats = [];
				foreach( $cats as $cat ) {
					$needle_cats[] = pq($cat)->attr('href');
				}
				$doc->unloadDocument();
				// $this->j($needle_cats);
				foreach($needle_cats as $cat) {
					
					// sleep(1);
					
					$this->get_content($cat);
				}
				return ;
			}
			// $this->j('категория ' . $cat_url,0);return;
			foreach(pq('.catalog-list-product .catalog-title-product a') as $product_item) {
				
				$product = [];
				
				$product['link'] = pq($product_item)->attr('href');
				
				$this->j($product['link'], 0);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$product['manufacturer'] = 'Yard Fox';
				
				$price = pq('.price');
				$price->remove('strike');
				$price = intval(preg_replace('/(\s|(Р\.))/', '', $price->text()));
				$product['price'] = $price;
				
				if(!$product['price']) {
					// $this->j($product['link'] . ' нет цены');
					// $good_doc->unloadDocument();
					// continue;
				}
				// $this->j($product);continue;
				
				$product['model'] = $product['sku'] = str_replace('Артикул: ', '', pq('.sku')->text());
				
				$product['name'] = trim(pq('h1')->text());
				
				$product['category'] = $category = pq('.top-nav a:last')->text();
				
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				
				$short_description = pq('.banner-title');
				if($short_description->length) {
					$product['short_description'] = $short_description->text();
				}
				
				$description = pq('.description');
				$description->find('.product-info-flex')->remove();
				
				$product['description'] = $description->html();
				
				$product = array_map('trim', $product);
								
				// $this->j($product);
				$product['img'] = [];
					
				$count_imgs = 0;
				foreach(pq('#owl-demo .item a') as $img)	{

					if( ++$count_imgs > 10 ){
						break;
					}
					
					$product['img'][] = str_replace(' ', '%20', pq($img)->attr('href'));
				}
				
				$product['img'] = array_unique($product['img']);
				
				// $this->j($product);continue;
				
				if(!count($product['img'])) {
					$this->j($product['link'] . ' нет картинок',0);
					$good_doc->unloadDocument();
					continue;
				}
				
				// поиск атрибутов
				$props_aliases = [
					'Вес самой лодки, кг'=>'Вес (кг)',
					'Вес'=>'Вес (кг)',
					'Вес кг.'=>'Вес (кг)',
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
					'Макс. частота вращения двигателя, об/мин'=>'Максимальные обороты двигателя, об/мин',
					'Максимальные обороты двигателя, (об/мин)'=>'Максимальные обороты двигателя, об/мин',
					'Максимальные обороты об/мин'=>'Максимальные обороты двигателя, об/мин',
					'Максимальные обороты, об/мин'=>'Максимальные обороты двигателя, об/мин',
					'Мощность двигателя, (кВт/л.с.)'=>'Мощность мотора, л.с.',
					'Мощность двигателя (л.с.)'=>'Мощность мотора, л.с.',
					// 'Максимальная мощность'=>'Максимальная мощность, кВт',
					'Мощность'=>'Мощность мотора, л.с.',
					'Мощность двигателя, л.с.'=>'Мощность мотора, л.с.',
					'Мощность, л.с'=>'Мощность мотора, л.с.',
					'Мощность двигателя, лс'=>'Мощность мотора, л.с.',
					'Мощность, л.с./кВт'=>'Мощность мотора, л.с.',
					'Объем двигателя'=>'Рабочий объём двигателя, см3',
					'Объём двигателя, см³'=>'Рабочий объём двигателя, см3',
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
					'Ширина гусеницы мм.'=>'Ширина гусеницы (мм)',
					'Длина гусеницы'=>'Длина гусеницы (мм)',
					'Длина лыжи'=>'Длина лыжи (мм)',
					'Ширина лыжи'=>'Ширина лыжи (мм)',
					'Скорость'=>'Макс. скорость, км/ч',
					'Топливный бак'=>'Топливный бак (л)',
					'Максимальная скорость'=>'Максимальная скорость, км/ч',
				];
				
				$product['props'] = [];
				$props = [];
				
				$_props = pq('.characteristics .har-row');
				foreach($_props as $key => $prop) {
					$props[$key] = [
					pq($prop)->find('.label')->text(),
					pq($prop)->find('.value')->text()
					];
				}	
				
				foreach($props as $prop) {
					
					$prop_name = trim($prop[0]);
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					$prop_val = trim($prop[1]);
					// $prop_val = preg_replace('/\s(мм|л|кг|км\/час|см2)$/', '', $prop_val);
					
					if($prop_name == 'Тип снегоуборщика') {
						$product['is_electro'] = ($prop_val == 'Электрический' )? true : false ;
						// continue;
					}
					if($prop_name == 'Тип перемещения') {
						$product['mov_type'] = $prop_val;
						// continue;
					}
					// if($prop_name == 'Ширина гусеницы (мм)') {
						// $product['width_gus'] = $prop_val;
					// }
					// if(in_array( $prop_name, ['Грузоподъемность', 'Вес (кг)'])) {
						// $prop_val = str_replace(' (кг|л)', '', $prop_val);
						// continue;
					// }
					// if($prop_name == 'Максимальная скорость, км/ч') {
						// $prop_val = str_replace('км/ч', '', $prop_val);
					// }
					$product['props'][] = [$prop_name, $prop_val];
				}
				
				switch($category) {
				
					case ('Снегоуборщики') :
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики ' . $product['manufacturer'];
						if(isset($product['is_electro'])) {
							$product['vendor_category'][] = $product['is_electro'] ?
								'Снегоуборщики@@Снегоуборщики электрические' :
								'Снегоуборщики@@Снегоуборщики бензиновые' ;
						} 
						if(isset($product['mov_type'])) {
							$product['vendor_category'][] = $product['mov_type'] == 'Гусеничный' ?
								'Снегоуборщики@@Снегоуборщики гусеничные' :
								'Снегоуборщики@@Снегоуборщики колесные' ;
						} 
						break;
				
					case ('Тракторы') :
						$product['vendor_category'][] = 'Садовая техника@@Тракторы садовые@@Тракторы садовые ' . $product['manufacturer'] ;
						break;
				
					case ('Колесные триммеры') :
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Газонокосилки ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Колесные триммеры';
						break;
				
					case ('Бензиновые газонокосилки') :
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Газонокосилки ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Бензиновые газонокосилки';
						break;
				
					case ('Электрические газонокосилки') :
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Газонокосилки ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Электрические газонокосилки';
						break;
				
					case ('Вертикуттеры') :
						$product['vendor_category'][] = 'Садовая техника@@Аэраторы, вертикутеры, скарификаторы@@Вертикуттеры ' . $product['manufacturer'] ;
						break;
				
					case ('Измельчители') :
						$product['vendor_category'][] = 'Садовая техника@@Измельчители@@Измельчители ' . $product['manufacturer'] ;
						break;
				
					case ('Подметальные машины') :
						$product['vendor_category'][] = 'Садовая техника@@Подметальные машины@@Подметальные машины ' . $product['manufacturer'] ;
						break;
				}
				if(!count($product['vendor_category'])) {
					$this->j($product,0);
					throw new Eception('Нет категории у ' . $product['link']);
				}
				
				$good_doc->unloadDocument();
				
				// $this->j($product);
				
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
	
	$Parser = new YardfoxParser('yardfox.ru', 'https://yardfox.ru');
	
	$Parser->exec();
