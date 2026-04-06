<?php
	
	require '../Parser.php';
	
	class Shyukar54Parser extends Parser {
		
		public function grab(){

			$needle_cats = [
			
			'/motobuksirovshchiki/',
			'/bolotohod/',
			
			];
			
			foreach($needle_cats as $cat) {
				
				sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			foreach(pq('.product-list .item .name a') as $product_item) {
				
				$product = [];
				
				$product['link'] = pq($product_item)->attr('href');
				
				sleep(1);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$product['manufacturer'] = 'Щукарь';
				
				$price = intval(pq('#formated_price')->attr('price'));
				
				$product['price'] = $price;
				if(!$product['price']) {
					$this->j($product['link'] . ' нет цены');
					$good_doc->unloadDocument();
					continue;
				}
				
				pq('.breadcrumb a')->remove();
				
				$product['name'] = trim(str_replace('»', '', pq('.breadcrumb')->text()));
				
				if(strpos($product['name'], 'ПЛМБ') !== false) {
					$product['category'] = $category = 'Болотоходы';
					$product['name'] = 'Мотор болотоход ' . $product['name'];
				} else {
					$product['category'] = $category = 'Мотобуксировщики';
				}
				
				$product['model'] = $product['sku'] = $product['name'];
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				$options = pq('.options');
				$description = '';
				if($options->length && trim($options->html())) {
				
					$description = $options->html();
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
				foreach(pq('#add-gallery [data-index] a') as $img)	{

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
				
					case ('Снегоходы') :
						$product['vendor_category'][] = 'Снегоходы@@Снегоходы ' . $product['manufacturer'];
						
						break;
				
					case ('Мотобуксировщики') :
						$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики ' . $product['manufacturer'] ;
						
						if(isset($product['max_power']) && $product['max_power'] == 15 ) {
							$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики 15 л.с.';
						}
					
						if(isset($product['width_gus']) && $product['width_gus'] == 500 ) {
							$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики 500мм';
						}
					
						break;
				
					case ('Болотоходы') :
						$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы Болотоходы';break;
				}
				if(!count($product['vendor_category'])) {
					// $this->j($product,0);
					$this->j('Нет категории у ' . $product['link']);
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
	
	$Parser = new Shyukar54Parser('щукарь54.рф', 'http://xn--54-6kc3b5ap5b2a.xn--p1ai');
	
	$Parser->exec();
