<?php
	
	require '../Parser.php';
	
	class MotopesParser extends Parser {
		
		public function grab(){

			$needle_cats = [
			
			'/index.php?route=product/category&path=111_112',
			'/index.php?route=product/category&path=109_125_108',
			'/index.php?route=product/category&path=109_110',
			'/index.php?route=product/category&path=118',
			
			];
			
			foreach($needle_cats as $cat) {
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			$this->j('Категория ' . $cat_url, 0);
			
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			
			foreach(pq('.product-grid .name a') as $product_item) {
				
				$product = [];
				
				$product['link'] = pq($product_item)->attr('href');
				$this->j($product['link'], 0);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$product['manufacturer'] = 'Щукарь';
				
				$price = intval(pq('.product-info .price')->text());
				
				$product['price'] = $price;
				if(!$product['price']) {
					$this->j($product['link'] . ' нет цены');
					$good_doc->unloadDocument();
					continue;
				}
				
				$product['name'] = pq('.breadcrumb [typeof="v:Breadcrumb"]:last')->remove()->text();
				$_category = trim(pq('.breadcrumb [typeof="v:Breadcrumb"]:last')->remove()->text());
				if( $_category == 'Главная' ) {
					if( strpos(mb_strtolower($product['name']), 'болотоход') !== false ) {
						$product['category'] = $category = 'Болотоходы';
					}
				} else {
					$product['category'] = $category = $_category;
				}
				// $this->j($product, 0);
				// continue;

				$product['model'] = $product['sku'] = $product['name'];
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				$options = pq('.options table');
				$description = '';
				if( $options->find('tr')->length ) {
				// echo $options = pq('.options table')->html(); die;
					foreach ( pq( 'tr input[type=radio]', $options) as $input) {
						pq($input)->attr('type', 'checkbox');
					}
					$description = '<h3>Дополнительный опции:</h3>' . $options->parent()->html();
					// $this->j($description);
					$product['short_description'] = '*Наличие опций и цену на дополнительное оборудование уточняйте по телефону!';
				}
				if($description) {
					$description = $description . ' <br/>' . pq('#tab-description')->html();
				} else {
					$description = pq('#tab-description')->html();
				}
				
				$product['description'] = $description;
				
				$product = array_map('trim', $product);
								
				$product['img'] = [];
					
				$count_imgs = 0;
				foreach(pq('.image a[itemprop="image"]') as $img)	{

					if( ++$count_imgs > 10 || strpos(pq($img)->attr('href'), 'no_image') !== false ) {
						break;
					}
					
					$product['img'][] = str_replace(' ', '%20', pq($img)->attr('href'));
				}
				
				$product['img'] = array_unique($product['img']);
				
				// $this->j($product,0);continue;
				
				if(!count($product['img']) ) {
					$this->j('нет картинок - ' . $product['link'], 0 );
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
					'Максимальные обороты двигателя, (об/мин)'=>'Максимальные обороты двигателя, об/мин',
					'Максимальные обороты об/мин'=>'Максимальные обороты двигателя, об/мин',
					'Максимальные обороты, об/мин'=>'Максимальные обороты двигателя, об/мин',
					'Мощность двигателя, (кВт/л.с.)'=>'Мощность мотора, л.с.',
					'Мощность двигателя (л.с.)'=>'Мощность мотора, л.с.',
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
				
				$_props = pq('#tab-attribute table tbody tr');
				foreach($_props as $key => $prop) {
					$props[$key] = [
					preg_replace('/:$/', '', pq($prop)->find('td:eq(0)')->text()),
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
					if($prop_name == 'Максимальная скорость, км/ч') {
						$prop_val = str_replace('км/ч', '', $prop_val);
					}
					$product['props'][] = [$prop_name, $prop_val];
				}
				
				switch($category) {
				
					case ('Мото') :
						$product['vendor_category'][] = 'Мототехника@@Трициклы';
						
						break;
				
					case ('Сани волокуши') :
						$product['vendor_category'][] = 'Мототехника@@Сани волокуши';
						
						break;
				
					case ('Мотобуксировщики') :
						$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики ' . $product['manufacturer'] ;
						$tmp = explode ('/', $product['name']);
						if(isset($tmp[1]) ) {
							$product['width_gus'] = intval($tmp[1]);
						}
						if(isset($tmp[2]) ) {
							$product['max_power'] = intval($tmp[2]);
						}
						if(isset($product['max_power']) && $product['max_power'] == 15 ) {
							$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики 15 л.с.';
						}
					
						if(isset($product['width_gus']) && $product['width_gus'] == 500 ) {
							$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики 500мм';
						}
					
						break;
				
					case ('Мотор-болотоход') :
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы Болотоходы';break;
				}
				if(!count($product['vendor_category'])) {
					// $this->j($product,0);
					$this->j('Нет категории у ' . $product['link']);
				}
				$good_doc->unloadDocument();
				
				// $this->j($product, 0); 
				
			$goods = [];
			if(file_exists(static::CACHE_FILE)){
				$goods = unserialize(file_get_contents(static::CACHE_FILE));
			}
			
			$goods[] = $product;
			file_put_contents(static::CACHE_FILE, serialize($goods));
			
			}
			// $this->j('ищем другую страницу',0);
			foreach ( pq('.pagination .links a', $doc) as $_a ){
				if(pq($_a)->text() == '>') {
					$href = pq($_a)->attr('href');
					// $doc->unloadDocument();
					Parser::j('Следующая страница - ' . $href, 0);
					$this->get_content($href);
				}
			}
			
			$doc->unloadDocument();
			
		}
		
	}
	
	$Parser = new MotopesParser('мотопес.рф', 'http://www.xn--e1angafnd.xn--p1ai/');
	
	$Parser->exec();
