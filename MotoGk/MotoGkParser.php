<?php
	
	require '../Parser.php';
	
	class MotoGkParser extends Parser {
		
		protected $brends;
		
		public function grab(){
			
			$this->brends = array_map('mb_strtolower', file( 'Brends.txt', FILE_SKIP_EMPTY_LINES | FILE_IGNORE_NEW_LINES ));
			// $this->j($this->brends);
			$needle_cats = [
				
				'/sadovaya-tehnika/aeratory',
				
				'/sadovaya-tehnika/vozduhoduvki-pylesosy',
				'/sadovaya-tehnika/vysotorezy',
				'/sadovaya-tehnika/kustorezy',
				
				'/sadovaya-tehnika/motokultivatory/kultivatory-benzinovye',
				'/sadovaya-tehnika/motokultivatory/kultivatory-elektricheskie',
				'/sadovaya-tehnika/motokultivatory/motobloki-benzinovye',
				'/sadovaya-tehnika/motokultivatory/motobloki-dizelnye',
				'/sadovaya-tehnika/motokultivatory/telegi-dlya-motoblokov',
				
				'/sadovaya-tehnika/gazonokosilki-i-trimmery/gazonokosilki-benzinovye',
				'/sadovaya-tehnika/gazonokosilki-i-trimmery/gazonokosilki-mehanicheskie',
				'/sadovaya-tehnika/gazonokosilki-i-trimmery/gazonokosilki-elektricheskie',
				'/sadovaya-tehnika/gazonokosilki-i-trimmery/trimmery-benzinovye',
				'/sadovaya-tehnika/gazonokosilki-i-trimmery/trimmery-elektricheskie',
				
				'/sadovaya-tehnika/opryskivateli-sadovye',
				
				'/sadovaya-tehnika/mashiny-podmetalnye',
				
				'/sadovaya-tehnika/motobuksirovschiki-motosobaka',
				
				'/snegouborochnaya-i-teplovaya-tehnika/snegouborschiki-elektricheskie',
				'/snegouborochnaya-i-teplovaya-tehnika/snegouborschiki',
				
				'/sadovaya-tehnika/pily-cepnye/benzopily',
				'/sadovaya-tehnika/pily-cepnye/elektropily',
			
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			$this->j($cat_url, 0);
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			
			// $this->j('категория ' . $cat_url,0);return;
			foreach(pq('.elements .element') as $product_item) {
				if( pq('.stock.empty', $product_item)->length ) {
					continue;
				}
				$product = [];
				
				$product['link'] = $this->site . pq('h3 a', $product_item)->attr('href');
				
				// sleep(1);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$price = pq('.main-parts .prices .price')->text();
				
				$price = (preg_replace("/\D/", '', $price));
				// $price = ord($price[1]);
				$product['price'] = $price;
				
				if(!$product['price']) {
					// $this->j($product, 0);
					$this->j($product['link'] . ' нет цены', 0);
					$good_doc->unloadDocument();
					continue;
				}
				// $this->j($product);continue;
				
				
				$product['name'] = htmlspecialchars(trim(pq('.breadcrumbs-links [itemprop="name"]:last ')->remove()->text()));
				
				$product['manufacturer']  = trim(pq('.breadcrumbs-links [itemprop="name"]:last ')->remove()->text());
				
				if( !in_array(mb_strtolower($product['manufacturer']), $this->brends)) {
					$product['category'] = $category = $product['manufacturer'];
					foreach($this->brends as $_brend) {
						if(strpos(mb_strtolower($product['name']), $_brend) !== false) {
							$firstChar = mb_substr($_brend, 0, 1);
							$then = mb_substr($_brend, 1, null);
							mb_strtoupper($firstChar) . $then;
							$product['manufacturer'] = mb_strtoupper($firstChar) . $then;
							break;
						}
					}
					
				} else {
					$product['category'] = $category = trim(pq('.breadcrumbs-links [itemprop="name"]:last ')->remove()->text());
				}
				if(mb_strtolower($product['manufacturer']) == 'olimp machinery') {
					$product['manufacturer'] = 'Olymp Machinery';
				}
				
				if(mb_strtolower($product['manufacturer']) == 'мобил-к') {
					$product['manufacturer'] = 'Мобил К';
				}
				
				pq('.main-parts .code')->find('.title')->remove();
				$product['model'] = $product['sku'] = str_replace(' акция', '', pq('.main-parts .code')->text());
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				
				// $short_description = pq('.banner-title');
				// $this->j($product);
				pq('.desc')->find('h2')->remove();
				$description = pq('.desc');
				
				$product['description'] = $description->html();
				
				$product['short_description'] = 'Цена не является окончательной, точную цену и сроки доставки уточняйте у менеджера';
				
				$product = array_map('trim', $product);
								
				// $this->j($product);
				$product['img'] = [];
					
				$count_imgs = 0;
				foreach(pq('.main-parts .image-view img') as $img)	{

					if( ++$count_imgs > 10 ){
						break;
					}
					$product['img'][] = $this->site . str_replace(' ', '%20', pq($img)->attr('data-zoom-image'));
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
				$product['tag'] = [];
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
						$product['tag'][] = 'Электрический'; 
					}
					if($prop_name == 'Бренд') {
						$product['manufacturer'] = $prop_val;
						$product['tag'][] = $product['manufacturer'];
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
				
				if( !isset($product['vendor_category']) || !count($product['vendor_category']) ) {
					$this->j('Нет категории ' . $product['category'],0);
					$this->j($product['link']);
					$this->j($product);
				}
				// 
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
	
	$Parser = new MotoGkParser('moto-gk.ru', 'https://moto-gk.ru');
	
	$Parser->exec();
