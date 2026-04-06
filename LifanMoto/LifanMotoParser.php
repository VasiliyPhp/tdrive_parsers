<?php
	
	require '../Parser.php';
	
	class LifanMotoParser extends Parser {
		
		protected $brends;
		
		public function grab(){
			
			$needle_cats = [
				
				'/catalog/dvigateli-lifan/',
				'/catalog/vibroplity-lifan/',
				'/catalog/generatory-lifan/',
				// '/catalog/snegootbrasyvateli-lifan/',
				// '/catalog/mototsikly-lifan/',
				'/catalog/moyki-vysokogo-davleniya-lifan/',
				'/catalog/motopompy-lifan/',
				// '/catalog/motobloki-lifan/',
				// '/catalog/motobloki-lifan/',
			
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
		
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			
			$this->j('категория ' . $cat_url,0);
			
			foreach(pq('.main .list-product .item-product') as $product_item) {
				if( pq('.bx_notavailable', $product_item)->length ) {
					// continue;
				}
				$product = [];
				
				$product['link'] = $this->site . pq('>a.head', $product_item)->attr('href');
				
				// sleep(1);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$price = pq('.main-content .price-wrap .price')->text();
				
				$price = intval(preg_replace("/\D/", '', $price));
				// $price = ord($price[1]);
				$product['price'] = $price;
				
				if(!$product['price']) {
					// $this->j($product, 0);
					$this->j($product['link'] . ' нет цены', 0);
					$good_doc->unloadDocument();
					continue;
				}
				// $this->j($product);continue;
				
				
				$product['name'] = trim(pq('.prod-detail h1 ')->text());
				
				$product['manufacturer']  = 'Lifan';
				
				$product['category'] = $category = trim(pq('.bx-breadcrumb .bx-breadcrumb-item a:last ')->text());
				
				$product['model'] = $product['sku'] = str_replace('Артикул: ', '', pq('.sku')->text());
				
				$product['vendor'] = $this->vendor;
				
				$short_description = pq('.short-desc')->text();
				// $this->j($product);
				pq('.desc')->find('h2')->remove();
				$description = pq('#w-detailed-description');
				
				$product['description'] = $description->html();
				
				$product['short_description'] = $short_description;
				
				$product = array_map('trim', $product);
								
				// $this->j($product);
				$product['img'] = [];
					
				$count_imgs = 0;
				foreach(pq('.col-left .bx_slide li .img.cnt_item') as $img)	{

					if( ++$count_imgs > 10 ){
						break;
					}
					$product['img'][] = $this->site . preg_replace('/background-image:url\(\'([^\']*)\'/', '$1', pq($img)->attr('style'));
				}
				
				$product['img'] = array_unique($product['img']);
				
				$this->j($product);continue;
				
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
					'Мощность, л.с.'=>'Мощность мотора, л.с.',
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
				
				$_props = pq('table.props_list tr');
				foreach($_props as $key => $prop) {
					$props[$key] = [
					pq($prop)->find('.char_name span')->text(),
					pq($prop)->find('.char_value span')->text()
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
					if($prop_name == 'Бренд') {
						$product['manufacturer'] = $prop_val;
						continue;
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
				// $this->j($product);
				$product['vendor_category'] = [];
				switch($category) {
				
					case ('Аэраторы') :
						$product['vendor_category'][] = 'Аэраторы, вертикутеры, скарификаторы';
						break;
				
					case ('Воздуходувки садовые') :
						$product['vendor_category'][] = 'Садовая техника@@Воздуходувки' ;
							
						break;
				
					case ('Высоторезы') :
						$product['vendor_category'][] = 'Садовая техника@@Высоторезы';
							
						break;
				
					case ('Кусторезы') :
						$product['vendor_category'][] = 'Садовая техника@@Кусторезы';
							
						break;
				
					case ('Телеги для мотоблоков') :
						$product['vendor_category'][] = 'Садовая техника@@Телеги для мотоблоков';
							
						break;
				
					case ('Мотоблоки бензиновые') :
						$product['vendor_category'][] = 'Садовая техника@@Мотоблоки@@Мотоблоки ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Мотоблоки@@Мотоблоки бензиновые' ;
						break;
				
					case ('Мотоблоки дизельные') :
						$product['vendor_category'][] = 'Садовая техника@@Мотоблоки@@Мотоблоки ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Мотоблоки@@Мотоблоки дизельные' ;
						break;
				
					case ('Культиваторы бензиновые') :
						$product['vendor_category'][] = 'Садовая техника@@Мотокультиваторы@@Мотокультиваторы ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Мотокультиваторы@@Культиваторы бензиновые' ;
						break;
				
					case ('Культиваторы электрические') :
						$product['vendor_category'][] = 'Садовая техника@@Мотокультиваторы@@Мотокультиваторы ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Мотокультиваторы@@Культиваторы электрические' ;
						break;
				
					case ('Аккумуляторные газонокосилки') :
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Газонокосилки ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Аккумуляторные газонокосилки';
						break;
				
					case ('Газонокосилки бензиновые') :
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Газонокосилки ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Бензиновые газонокосилки';
						break;
				
					case ('Газонокосилки механические') :
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Газонокосилки ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Механические газонокосилки';
						break;
				
					case ('Газонокосилки электрические') :
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Газонокосилки ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Электрические газонокосилки';
						break;
				
					case ('Опрыскиватели садовые') :
						$product['vendor_category'][] = 'Садовая техника@@Опрыскиватели';
						break;
				
					case ('Мотобуксировщики (мотособака)') :
						$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики ' . $product['manufacturer'] ;
						if( strpos($product['name'], 'Сани - волокуши') !== false ){
							$product['vendor_category'][] = 'Мототехника@@Сани волокуши';
						}
						break;
				
					case ('Снегоуборщики бензиновые') :
						$product['vendor_category'][] = 'Садовая техника@@Снегоуборщики@@Снегоуборщики ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Снегоуборщики@@Снегоуборщики бензиновые';
						break;
				
					case ('Снегоуборщики электрические') :
						$product['vendor_category'][] = 'Садовая техника@@Снегоуборщики@@Снегоуборщики ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Снегоуборщики@@Снегоуборщики электрические';
						break;
				
					case ('Бензопилы') :
						$product['vendor_category'][] = 'Садовая техника@@Цепные пилы@@Пилы ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Цепные пилы@@Бензиновые пилы';
						break;
				
					case ('Электропилы') :
						$product['vendor_category'][] = 'Садовая техника@@Цепные пилы@@Пилы ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Цепные пилы@@Электропилы';
						break;
				
					case ('Триммеры электрические') :
						$product['vendor_category'][] = 'Садовая техника@@Триммеры@@Триммеры ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Триммеры@@Электрические триммеры';
						break;
				
					case ('Аккумуляторные триммеры') :
						$product['vendor_category'][] = 'Садовая техника@@Триммеры@@Триммеры ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Триммеры@@Аккумуляторные триммеры';
						break;
				
					case ('Триммеры бензиновые') :
						$product['vendor_category'][] = 'Садовая техника@@Триммеры@@Триммеры ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Триммеры@@Бензиновые триммеры';
						break;
				
					case ('Машины подметальные') :
						$product['vendor_category'][] = 'Садовая техника@@Подметальные машины';
						break;
				}
				if(!count($product['vendor_category'])) {
					$this->j($product,0);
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
			$next_page = $doc->find('.navigator a.current')->next('a');
			if($next_page->length){
				$href = $this->site . $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
	}
	
	$Parser = new LifanMotoParser('lifan-moto.ru', 'https://lifan-moto.ru');
	
	$Parser->exec();
