<?php
	
	require '../Parser.php';
	
	class Bts76Parser extends Parser {
		
		public function grab(){

			$needle_cats = [
			
			'/catalog/buksirovshhiki/',
			'/catalog/snegoxod/',
			
			];
			
			foreach($needle_cats as $cat) {
				
				sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			// $this->j(pq($doc)->__toString());
			
			foreach(pq('#pdopage .item .text a') as $product_item) {
				
				$product = [];
				
				$product['link'] = $this->site . '/' .  pq($product_item)->attr('href');
				
				sleep(1);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$modifications = [];
				foreach(pq('.modification table tbody tr') as $modification) {
				
					$price = intval(str_replace(' ', '', pq('td:eq(1)', $modification)->text()));
					$p_name = pq('td:eq(0) .small', $modification);
					$p_name->find('b')->remove();
					$modifications[] = [
						'price' => $price,
						'name' => trim($p_name->text()),
					
					];
				
				}
				
				$product['manufacturer'] = 'БТС';
				$name = $product['model'] = $product['sku'] = trim(pq('.breadcrumb-item:last')->remove()->text());
				
				
				// $product['stock_status'] = pq('.pcard-stock')->hasClass('empty')? 6 : 7;
				
				$product['stock'] = 1;
				
				$product['vendor'] = $this->vendor;
				
				$description = pq('#section_1:not(.video) .container')->html();
				
				$product['description'] = $description;
				
				$product['short_description'] = pq('[itemprop="description"]')->html();
				
				$product = array_map('trim', $product);
				
				$product['modifications'] = $modifications;
				
				$product['img'] = [];
					
				$count_imgs = 0;
				foreach(pq('.big-gallery .item img') as $img)	{

					if( ++$count_imgs > 10 ){
						break;
					}
					
					$product['img'][] = $this->site . str_replace(' ', '%20', pq($img)->attr('src'));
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
					'Мощность, л.с'=>'Мощность мотора, л.с.',
					'Мощность, л.с./кВт'=>'Мощность мотора, л.с.',
					'Объем двигателя'=>'Рабочий объём двигателя, см3',
					'Объём двигателя'=>'Рабочий объём двигателя, см3',
					'Объем двигателя, куб.см'=>'Рабочий объём двигателя, см3',
					'Объём цилиндров рабочий, см. куб.'=>'Рабочий объём двигателя, см3',
					'Объём, см.куб'=>'Рабочий объём двигателя, см3',
					'Полная масса, кг'=>'Вес (кг)',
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
					'Длина гусеницы'=>'Длина гусеницы (мм)',
					'Длина лыжи'=>'Длина лыжи (мм)',
					'Ширина лыжи'=>'Ширина лыжи (мм)',
					'Скорость'=>'Макс. скорость, км/ч',
					'Топливный бак'=>'Топливный бак (л)',
				];
				
				$product['props'] = [];
				$props = [];
				
				$_props = pq('#fullparams table tr');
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
					if($prop_name == 'Тип двигателя/охлаждение') {
						list($engine_type, $cooling_type) = explode('/', $prop_val);
						$product['props'][]  = ['Тип двигателя', $engine_type];
						$product['props'][]  = ['Охлаждение', $cooling_type];
						$product['engine_type'] = $engine_type;
						continue;
					}
					
					if($prop_name == 'Мощность мотора, л.с.') {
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
				
				$product['category'] = $category = trim(pq('.breadcrumb-item:last')->text());
				
				switch($category) {
				
					case ('Снегоходы') :
						$product['vendor_category'][] = 'Снегоходы@@Снегоходы ' . $product['manufacturer'];
						// $product['price'] += 20000;
						break;
				
					case ('Буксировщики') :
						$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики ' . $product['manufacturer'] ;
						if(isset($product['width_gus']) && $product['width_gus'] == 500 ) {
							$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики 500мм';
						}
						break;
				
					case ('snegohodi') :
						$product["name"] = 'Снегоход ' . $product["manufacturer"] . ' ' . $product["name"];
						$product['vendor_category'][] = 'Мототехника@@Снегоходы@@Снегоходы ' . $product['manufacturer'];break;
				
					case ('electrotransport') :
						$is_iScooter = strpos($product['name'], 'Электроскутер') !== false;
						// $this->j($is_iScooter);
						if( $is_iScooter ) {
							$product['vendor_category'][] = 'Электротранспорт@@Электроскутери@@Электроскутери ' . $product['manufacturer'];
						} else {
							$product['vendor_category'][] = 'Электротранспорт@@Электробуксировщики@@Электробуксировщики ' . $product['manufacturer'];
						}
						$product['price'] += 7000;
						break;
				
					case ('Квадроциклы') :
						$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Квадроциклы ' . $product['manufacturer'];
						break;
				
				}
				if(!count($product['vendor_category'])) {
					// $this->j($product,0);
					$this->j('Нет категории у ' . $product['link']);
				}
				
				$good_doc->unloadDocument();
				
				foreach($modifications as $mod) {
					
					$reg_result = [];
					// preg_match('/(:?\s|\/)([\d\.])\sл\.с/', $mod['name'], $reg_result);
					preg_match('/(:?\s|\/)?([\d\.]+)\sл\.с/', $mod['name'], $reg_result);
					
					if(isset($reg_result[2]) && $reg_result[2] ) {
						$product['props']['power'] = ['Мощность мотора, л.с.', $reg_result[2]];
					}
					
					if(isset($reg_result[2]) && $reg_result[2] == '15') {
						$product['vendor_category']['tag'] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики 15 л.с.';
					}
					// $this->j([$mod['name'], $reg_result]);
					$product['name'] = $name . " ({$mod['name']})";
					$product['price'] = ( $category == 'Снегоходы' ) ? $mod['price'] + 20000 : $mod['price'] + 7000;
					$product['h1'] = $product['name'];
					
					// $this->j($product,0);
					
					$goods = [];
					if(file_exists(static::CACHE_FILE)){
						$goods = unserialize(file_get_contents(static::CACHE_FILE));
					}
					
					$goods[] = $product;
					file_put_contents(static::CACHE_FILE, serialize($goods));
					
				}
				
				
				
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
	
	$Parser = new Bts76Parser('bts76.ru', 'https://bts76.ru');
	
	$Parser->exec();
