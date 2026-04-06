<?php
	
	require '../Parser.php';
	
	class SeaProParser extends Parser {
		
		private $props = [];
		
		public function grab(){
			
			$needle_cats = [
			
			'/catalog/elektromotory-sea-pro/motor-yakor/',
			'/catalog/elektromotory-sea-pro/trantsevye/',
			'/catalog/elektromotory-sea-pro/aksessuary-dlya-elektromotorov/',
			
			'/catalog/lodochnye-motory/2-takt/',
			'/catalog/lodochnye-motory/4-takt/',
			'/catalog/lodochnye-motory/tarpon/',
			'/catalog/lodochnye-motory/mercury-4-taktnye/',
			'/catalog/lodochnye-motory/bolotohodnyy-motor/',
			'/catalog/lodochnye-motory/vodometnye-nasadki/',
			
			'/catalog/lodki-pvh/grebnye/',
			'/catalog/lodki-pvh/motornye/',
			'/catalog/lodki-pvh/aksessuary-dlya-lodok/',
			
			'/catalog/aksessuary/lebedki/',
			'/catalog/aksessuary/reguliruemyy-tranets/',
			'/catalog/aksessuary/opornyy-modul/',
			'/catalog/aksessuary/rama-reduktor-bolotohoda/',
			'/catalog/aksessuary/bystrosemnye-ploschadki/',
			
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			$this->j('категория ' . $cat_url, 0);
			
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			// $this->j($doc->__toString());
			foreach(pq('.product-column>a') as $product_item) {
				
				$product = [];	
				
				// sleep(1);
				$product['link'] = $this->site . pq($product_item)->attr('href');
				// $this->j($product['link'],0);
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$product['name'] = trim(preg_replace('/\s+/', ' ', pq('.motors-name')->text()));
				if(!$product['name']) {
					// $this->j('нет названия - ' . $product['link'],0);
					$good_doc->unloadDocument();
					$this->get_content($product['link']);
					continue;
					
				}
				
				$product['price'] =  intval(preg_replace('/\D/', '', floatval(pq('#block_price')->text())));
				
				if(!$product['price']) {
					// $this->j('нет цены - ' . $product['link'],0);
					// $good_doc->unloadDocument();
					// continue;
					
				}
				$product['h1'] = $product['name'];
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				
				foreach(pq('.prodprops tr') as $desc_item) {
					if( strpos(pq($desc_item)->text(), 'цена') !== false) {
						pq($desc_item)->remove();
					}
					if( !trim(pq('td:eq(1)', $desc_item)->text()) ) {
						pq($desc_item)->remove();
					}
				}
				
				$description = pq('.prodprops')->html();
				
				$product['description'] = $description;
				$product['category'] = $category = pq('#crumbs a:last')->text();
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('#carousel img') as $img)	{
					
					if(++$count_imgs > 10){
						break;
					}
					
					$product['img'][] = $this->site . pq($img)->attr('fuckingbig');
				}
				
				// поиск атрибутов
				$props_aliases = [
				'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
				'Рабочий объем цилиндра, см.куб'=>'Рабочий объём двигателя, см3',
				'Вес в упаковке, кг'=>'Вес в упаковке (кг)',
				'Сухой вес, кг'=>'Вес (кг)',
				'Вес мотора (кг)'=>'Вес (кг)',
				'Вес, кг'=>'Вес (кг)',
				'Вес, кг.'=>'Вес (кг)',
				'Габариты ВxШxД (мм)'=>'Габаритные размеры мм.',
				'Габариты, мм'=>'Габаритные размеры мм.',
				'Габариты, мм.'=>'Габаритные размеры мм.',
				'Грузоподъемность,кг'=>'Грузоподъемность, кг',
				'Грузоподьемность, кг.'=>'Грузоподъемность, кг',
				'Диаметр цилиндра / ход поршня, мм.'=>'Диаметр цилиндра / ход поршня, мм',
				'Длина дейдвуда (in/см)'=>'Длина дейдвуда, мм',
				'Кол-во отсеков'=>'Количество отсеков',
				'Количество передач'=>'Кол-во передач',
				'Макс. мощность мотора, л.с.'=>'Мощность мотора, л.с.',
				'Мощность, л.с / кВт'=>'Мощность мотора, л.с.',
				'Максимальная мощность мотора, л.с'=>'Мощность мотора, л.с.',
				'Мощность'=>'Мощность мотора, л.с.',
				'Максимальные обороты (об/мин)'=>'Максимальные обороты двигателя, об/мин',
				'Максимальные рабочие обороты (об/мин)'=>'Максимальные обороты двигателя, об/мин',
				'Напряжение питания (в)'=>'Напряжение, В',
				'Пассажировместимость, чел.'=>'Пассажировместимость',
				'Передаточное отношение редуктора'=>'Передаточное отношение',
				'Топливный бак, л.'=>'Топливный бак, л',
				'Управление мотором'=>'Управление мотором:',
				'Цвета'=>'Цвет',
				];
				
				$product['props'] = [];
				
				foreach(pq('.productprops tr') as $prop) {
					$prop_name = trim(pq('td:eq(0)', $prop)->text());
					$prop_val = trim(pq('td:eq(1)', $prop)->text());
					
					// $this->props[] = $prop_name;
					// $this->props = array_unique($this->props);
					// continue;
					if( in_array($prop_name, [
						'-',
						'Быстрый спуск',
						'Длина/диаметр троса',
						'Водоизмещение лодки (кг)',
						'Высота дейдвуда, мм.',
						'Высота регулировки, мм.',
						'Диаметр проводов питания (мм)',
						'Диапазон изменения',
						'Дистанционное управление',
						'Комплект поставки',
						'Максимальная тяга (Lb/кг)',
						'Максимальная электрическая мощность (Вт)',
						'Максимальное потребление тока (Ачас)',
						'Максимальный вес якоря, кг',
						'Минимальная рекомендумая емкость АКБ (Ачас)',
						'Описание',
						'Скорость подъема якоря, м/мин',
						'Совместимость',
						'Способ управления',
						'Среднее потребление тока (Ачас)',
						'Требуемый аккумулятор',
					]) ) {
						continue;
					}
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					
					if(!$prop_val) {
						continue;
					}
					if($prop_name == 'Модель') {
						$product['model'] = $product['sku'] = $prop_val;
						continue;
					}
					
					if($prop_name == 'Рекомендуемая розничная цена') {
						$product['price'] = $prop_val;
						continue;
					}
					
					
					// if($prop_name == 'Длина дейдвуда, мм') {
						// $prop_val = explode('/', $prop_val)[1];
					// }
					
					
					if($prop_name == 'Рабочий объем, см3') {
						$prop_val = (int)$prop_val;
					}
					if($prop_name == 'Мощность мотора, л.с.') {
					// $this->j(explode('/', $prop_val));
						$prop_val = floatval(str_replace(',','.', trim(explode('/', $prop_val)[0])));
						$prop_name = 'Мощность мотора, л.с.';
					}
					
					$product['props'][] = [$prop_name, $prop_val];
				}
				// continue;
				// $this->j($product);
				
				
				// Электромоторы
				if(strpos($cat_url, '/catalog/elektromotory-sea-pro/motor-yakor/') !== false){
					$product['manufacturer'] = 'SEA-PRO';
					$product['name'] = 'Электромотор ' . $product['name'];
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы Электромоторы@@Электромоторы ' . $product['manufacturer'];
					
				} 
				if(strpos($cat_url, '/catalog/elektromotory-sea-pro/trantsevye/') !== false){
					$product['manufacturer'] = 'SEA-PRO';
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы Электромоторы@@Электромоторы ' . $product['manufacturer'];
					
				} 
				elseif(strpos($cat_url, '/catalog/elektromotory-sea-pro/aksessuary-dlya-elektromotorov/') !== false){
					$product['manufacturer'] = 'SEA-PRO';
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы Электромоторы@@Аксессуары для электромоторов';
					
				}
				
				//лодочные моторы sea pro
				if(strpos($cat_url, '/catalog/lodochnye-motory/2-takt/') !== false){
					$product['manufacturer'] = 'SEA-PRO';
					$product['name'] = 'Лодочный мотор SEA-PRO ' . $product['name'];
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы двухтактные';
					if( strpos($product['name'], 'Водометный') !== false) {
						$product['vendor_category'][] = 'Лодочные моторы@@Водометные моторы';
					}
					
					$product['is_motor'] = true;
					
				} 
				elseif(strpos($cat_url, '/catalog/lodochnye-motory/4-takt/') !== false){
					$product['manufacturer'] = 'SEA-PRO';
					$product['name'] = 'Лодочный мотор SEA-PRO ' . $product['name'];
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы четырехтактные';
					if( strpos($product['name'], 'Водометный') !== false) {
						$product['vendor_category'][] = 'Лодочные моторы@@Водометные моторы';
					}
					$product['is_motor'] = true;
				}
				elseif(strpos($cat_url, '/catalog/lodochnye-motory/tarpon/') !== false){
					$product['manufacturer'] = 'SEA-PRO';
					$product['name'] = 'Лодочный мотор ' . $product['name'];
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы двухтактные';;
					if( strpos($product['name'], 'EFI') !== false) {
						$product['vendor_category'][] = 'Лодочные моторы@@Инжекторные моторы (EFI)';
					}
					$product['is_motor'] = true;
				}
				
				//лодочные моторы mercury				
				if(strpos($cat_url, '/catalog/lodochnye-motory/mercury-4-taktnye/') !== false){
					$product['manufacturer'] = 'Mercury';
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы четырехтактные';
					if( strpos($product['name'], 'EFI') !== false) {
						$product['vendor_category'][] = 'Лодочные моторы@@Инжекторные моторы (EFI)';
					}
					$product['is_motor'] = true;
				} 
				
				// болотоходы
				if(strpos($cat_url, '/catalog/lodochnye-motory/bolotohodnyy-motor/') !== false){
					$product['manufacturer'] = 'SEA-PRO';
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
					$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы Болотоходы';
					$product['is_motor'] = true;
					
				}
				
				// водометные насадки
				elseif(strpos($cat_url, '/catalog/lodochnye-motory/vodometnye-nasadki/') !== false){
					$product['manufacturer'] = 'SEA-PRO';
					$product['vendor_category'][] = 'Лодочные моторы@@Водометные насадки';
					
				}
				
				// лодки
				if(strpos($cat_url, '/catalog/lodki-pvh/grebnye/') !== false){
					$product['manufacturer'] = 'SEA-PRO';
					$product['name'] = 'Лодка ' . $product['name'];
					$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'];
					$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Гребные лодки';
					$product['is_lodka'] = true;
					
				} 
				
				if(strpos($cat_url, 'catalog/lodki-pvh/motornye/seriya-layt/') !== false){
					$product['manufacturer'] = 'SEA-PRO';
					$product['name'] = 'Лодка ' . $product['name'];
					$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'] . '@@Серия Лайт';
					$product['is_lodka'] = true;
					
				} 
				if(strpos($cat_url, '/catalog/lodki-pvh/motornye/seriya-normal/') !== false){
					$product['manufacturer'] = 'SEA-PRO';
					$product['name'] = 'Лодка ' . $product['name'];
					$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Лодки ' . $product['manufacturer'] . '@@Серия Нормал';
					$product['is_lodka'] = true;
					
				} 
				
				// лебедки
				if(strpos($cat_url, '/catalog/aksessuary/lebedki/') !== false){
					$product['manufacturer'] = 'SEA-PRO';
					$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Аксессуары для лодок ПВХ@@Лебедки';
					
				}
				// регулируемые транцы
				if(strpos($cat_url, '/catalog/aksessuary/reguliruemyy-tranets/') !== false){
					$product['manufacturer'] = 'SEA-PRO';
					$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Аксессуары для лодок ПВХ';
					
				}
				// опорный модуль
				if(strpos($cat_url, '/catalog/aksessuary/opornyy-modul/') !== false){
					$product['manufacturer'] = 'SEA-PRO';
					$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Аксессуары для лодок ПВХ';
					
				}
				// рама редуктор болотохода
				if(strpos($cat_url, '/catalog/aksessuary/rama-reduktor-bolotohoda/') !== false){
					$product['manufacturer'] = 'SEA-PRO';
					$product['vendor_category'][] = 'Лодки и катера@@Лодки ПВХ@@Аксессуары для лодок ПВХ';
					
				}
				
				if( isset($product['is_lodka']) ) {
					$col_props = array_column($product['props'], 1, 0);
					$vendor_category = 'Лодки и катера@@Лодки ПВХ';
					
					if( isset($col_props['Тип пола']) && in_array($col_props['Тип пола'], ['алюминиевый','фанерный']) ) {
						$product['vendor_category'][] = $vendor_category . '@@Пайольные';
					}
					
						// раскидываем по категориям тегов по длине лодки
					if(isset($col_props['Длина, см'])){
						$length = (int)$col_props['Длина, см'];
						if( $length >= 300 && $length <= 350) {
							$product['vendor_category'][] = $vendor_category . '@@от 3 до 3,5 м';
						}
						if( $length > 350 && $length < 400) {
							$product['vendor_category'][] = $vendor_category . '@@от 3.6 до 3.9 м';
						}
						if( $length >= 400 && $length <= 500) {
							$product['vendor_category'][] = $vendor_category . '@@от 4 до 5 м';
						}
					}
					
					if( isset($col_props['Мощность мотора, л.с.']) ) {
						switch($col_props['Мощность мотора, л.с.']) {
							case '15' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 15 л/с';
								break;
								
							case '9,8' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 9,9 л/с';
								break;
								
							case '9.8' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 9,9 л/с';
								break;
								
							case '9,9' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 9,9 л/с';
								break;
								
							case '9.9' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 9,9 л/с';
								break;
								
							case '5' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 5 л/с';
								break;
								
						}
					}
					
				}
				// $this->j($product);
				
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
			$next_page = $doc->find('.bx-pag-next a');
			if($next_page->length){
				$href = $this->site . $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
				// $this->j($goods);
		}
		
	}
	
	$Parser = new SeaProParser('sea-pro.ru', 'http://www.sea-pro.ru');
	
	$Parser->exec();
