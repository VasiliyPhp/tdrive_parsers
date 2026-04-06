<?php
	
	require '../Parser.php';
	
	class PilaOnlineParser extends Parser {
		
		public function grab(){
			
			$needle_cats = [
				
				'/catalog/motobloki-i-kultivatory/motobloki/',
				
				'/catalog/motobloki-i-kultivatory/kultivatory/',
				
				'/catalog/snegouborshchiki/snegouborshchiki-elektricheskie/',
				'/catalog/snegouborshchiki/snegouborshchiki-akkumulyatornye/',
				'/catalog/snegouborshchiki/snegouborshchiki-benzinovye/',
				
				'/catalog/gazonokosilki/elektricheskie_gazonokosilki/',
				'/catalog/gazonokosilki/akkumulyatornye_gazonokosilki/',
				'/catalog/gazonokosilki/benzinovye_gazonokosilki/',
				'/catalog/gazonokosilki/mekhanicheskie-gazonokosilki/',
				
				'/catalog/gazonokosilki/skarifikatory_aeratory/',
				
				'/catalog/trimmery/akkumulyatornye_trimmery/',
				'/catalog/trimmery/benzotrimmery/',
				'/catalog/trimmery/elektrotrimmery/',
			
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			
			// $this->j('категория ' . $cat_url,0);return;
			foreach(pq('.catalog_block .catalog-block-view__item') as $product_item) {
				if( pq('.item-stock .order', $product_item)->length ) {
					continue;
				}
				$product = [];
				
				$product['link'] = $this->site . pq('.item-title a', $product_item)->attr('href');
				
				// sleep(1);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$price = pq('.price:not(discount)');
				$price->remove('strike');
				$price = intval(preg_replace('/(\s|(Р\.))/', '', $price->text()));
				$product['price'] = $price;
				
				if(!$product['price']) {
					$this->j($product['link'] . ' нет цены');
					$good_doc->unloadDocument();
					continue;
				}
				// $this->j($product);continue;
				
				$product['model'] = $product['sku'] = pq('.article__value')->text();
				
				$product['name'] = trim(pq('h1#pagetitle')->text());
				
				$product['category'] = $category = pq('.breadcrumbs__link:last')->text();
				
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				
				// $short_description = pq('.banner-title');
				// $this->j($product);
				
				$description = pq('#desc div[itemprop="description"]');
				
				$product['description'] = $description->html();
				
				$product = array_map('trim', $product);
								
				// $this->j($product);
				$product['img'] = [];
					
				$count_imgs = 0;
				foreach(pq('.product-detail-gallery div[id^=photo] img') as $img)	{

					if( ++$count_imgs > 10 ){
						break;
					}
					$product['img'][] = $this->site . str_replace(' ', '%20', pq($img)->attr('data-src'));
					$product['img'] = array_unique($product['img']);
				}
				
				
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
				
					case ('Снегоуборщики аккумуляторные') :
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики ' . $product['manufacturer'];
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики аккумуляторные';
						break;
				
					case ('Снегоуборщики бензиновые') :
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики ' . $product['manufacturer'];
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики бензиновые' ;
							
						break;
				
					case ('Снегоуборщики электрические') :
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики ' . $product['manufacturer'];
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики электрические';
							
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
				
					case ('Бензиновые газонокосилки') :
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Газонокосилки ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Бензиновые газонокосилки';
						break;
				
					case ('Механические газонокосилки') :
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Газонокосилки ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Механические газонокосилки';
						break;
				
					case ('Электрические газонокосилки') :
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Газонокосилки ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Электрические газонокосилки';
						break;
				
					case ('Фронтальные косилки') :
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Газонокосилки ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Фронтальные косилки';
						break;
				
					case ('Скарификаторы, аэраторы') :
						$product['vendor_category'][] = 'Садовая техника@@Аэраторы, вертикутеры, скарификаторы@@' . $product['manufacturer'] ;
						break;
				
					case ('Электротриммеры') :
						$product['vendor_category'][] = 'Садовая техника@@Триммеры@@Триммеры ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Триммеры@@Электрические триммеры';
						break;
				
					case ('Аккумуляторные триммеры') :
						$product['vendor_category'][] = 'Садовая техника@@Триммеры@@Триммеры ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Триммеры@@Аккумуляторные триммеры';
						break;
				
					case ('Бензотриммеры') :
						$product['vendor_category'][] = 'Садовая техника@@Триммеры@@Триммеры ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Триммеры@@Бензиновые триммеры';
						break;
				
					case ('Подметальные машины') :
						$product['vendor_category'][] = 'Садовая техника@@Подметальные машины@@Подметальные машины ' . $product['manufacturer'] ;
						break;
				}
				if(!count($product['vendor_category'])) {
					$this->j($product,0);
					$this->j('Нет категории у ' . $product['link']);
				}
				
				$product['vendor_category'] = array_map('trim', $product['vendor_category']);
				foreach($product['vendor_category'] as &$pvc) {
					$pvc = array_unique(explode('@@', $pvc));
					$pvc = implode('@@', $pvc);
					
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
			$next_page = $doc->find('.module-pagination a.flex-next');
			if($next_page->length){
				$href = $this->site . $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
	}
	
	$Parser = new PilaOnlineParser('pila-online', 'https://pila-online.ru');
	
	$Parser->exec();
