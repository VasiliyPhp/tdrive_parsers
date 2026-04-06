<?php
	
	require '../Parser.php';
	
	class MobilkParser extends Parser {
		
		public function grab(){
			
			$needle_cats = [
				'/catalog/motobloki/',
				'/catalog/aeratory_vertikutery_skarifikatory/',
				'/catalog/vozdukhoduvki/',
				'/catalog/vysotorezy/',
				'/catalog/gazonokosilki/benzinovye/',
				'/catalog/gazonokosilki/elektricheskie/',
				'/catalog/gazonokosilki/akkumulyatornye/',
				'/catalog/kustorezy/akkumulyatornyekustorezi/',
				'/catalog/kustorezy/elektricheskiekustorezi/',
				'/catalog/motokultivatory/',
				'/catalog/benzotrimmery/benzinovyem/',
				'/catalog/benzotrimmery/elektricheskiem/',
				'/catalog/opryskivateli/akkumulyatornyeop/',
				'/catalog/podmetalnye_mashiny/',
				'/catalog/snegouborochnaya_tekhnika/akkumulyatornyesneg/',
				'/catalog/snegouborochnaya_tekhnika/benzinovyesneg/',
				'/catalog/snegouborochnaya_tekhnika/elektricheskiesneg/',
				'/catalog/tsepnye_pily/akkumulyatornyepili/',
				'/catalog/tsepnye_pily/benzinovyepili/',
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			
			$this->j('категория ' . $cat_url,0);
			foreach(pq('#catalogLineList .itemRow ') as $product_item) {
				if(pq('.outOfStock', $product_item)->length) {
					continue;
				}
				$product = [];
				
				$product['link'] = $this->site . pq(' a.name', $product_item)->attr('href');
				
				// sleep(1);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$product['manufacturer'] = 'Мобил К';
				
				$price = pq('[itemprop="price"]');
				$price = $price->attr('content');
				$product['price'] = $price;
				
				if(!$product['price']) {
					$this->j($product['link'] . ' нет цены');
					$good_doc->unloadDocument();
					continue;
				}
				
				// $product['model'] = $product['sku'] = str_replace('Артикул: ', '', pq('.sku')->text());
				
				$product['name'] = htmlspecialchars(trim(pq('h1.changeName')->text()));
	
				$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
				$product['h1'] = $product['name'];
							
				$product['category'] = $category = pq('#breadcrumbs li[itemscope] a:last')->text();
				
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				
				$short_description = pq('.changeShortDescription');
				if($short_description->length) {
					$product['short_description'] = $short_description->text();
				}
				$description = pq('.product-description .description');
				$description->find('.description-parts')->remove();
				foreach(pq('a', $description) as $_a ){
					pq($_a)->replaceWith(pq($_a)->text());
				}
				$product['description'] = $description->html();
				$product['tag'] = [];
				foreach(  pq('#elementProperties table tr') as $__prop ) {
					if(strpos(pq($__prop)->text(), 'Другие товары') !== false ){
						pq('td:eq(2)', $__prop)->remove();
						$other = trim(pq('td:eq(1)', $__prop)->text());
						$other = mb_strtoupper(mb_substr($other, 0, 1)) . mb_substr($other, 1, mb_strlen($other));
						$product['tag'][] = $other;
					}
					if(strpos(pq($__prop)->text(), 'ВИДЕО О КОМПАНИИ') !== false ){
						pq($__prop)->remove();
					}
					elseif(strpos(pq($__prop)->text(), 'Что может') !== false ){
						$_mozhet = explode('/', pq('td:eq(1)', $__prop)->text());
						array_map('trim',$_mozhet);
						foreach($_mozhet as $__mozh ){
							$product['tag'][] = trim($__mozh);
							
						}
						// die;
						pq($__prop)->remove();
					}
				}
				$product['description'] .= pq('#elementProperties table')->html();
				
				// $product = array_map('trim', $product);
				// $this->j($product);				
								
				// $this->j($product);
				$product['img'] = [];
					
				$count_imgs = 0;
				foreach(pq('#pictureContainer .item a') as $img)	{

					if( ++$count_imgs > 10 ){
						break;
					}
					
					$product['img'][] = $this->site . str_replace(' ', '%20', pq($img)->attr('href'));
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
					'Максимальное количество оборотов'=>'Максимальные обороты двигателя, об/мин',
					'Макс. частота вращения двигателя, об/мин'=>'Максимальные обороты двигателя, об/мин',
					'Максимальные обороты двигателя, (об/мин)'=>'Максимальные обороты двигателя, об/мин',
					'Максимальные обороты об/мин'=>'Максимальные обороты двигателя, об/мин',
					'Максимальные обороты, об/мин'=>'Максимальные обороты двигателя, об/мин',
					'Максимальная мощность мотора, л.с'=>'Мощность мотора, л.с.', // для лодок
					'Максимальная мощность, л.с.'=>'Мощность мотора, л.с.', // для лодок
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
				
				// поиск модификаций
				$mods = pq('.elementSkuProperty');
				$product['mod'] = [];
				if($mods->length) {
					$mod_items = [];
					$engines = [];
					foreach( pq('.skuDropdownListItem', $mods) as $mod ) {
						$differential = false;
						if(pq($mod)->attr('data-name') == 'ENGINE') {
							$engines[] = pq($mod)->attr('data-name') . ':' . pq($mod)->attr('data-value');
						}
						else {
							$differential = true;
						}
						$mod_items[] = pq($mod)->attr('data-name') . ':' . pq($mod)->attr('data-value');
					}
					// $this->j(implode('; ', $mod_items));
					
					$ce = pq('#catalogElement');
					$data = [
						'act'=>'selectSku',
						'level'=>'1',
						'iblock_id' => $ce->attr('data-iblock-id'),
						'prop_id' => $ce->attr('data-prop-id'),
						'product_id' => $ce->attr('data-product-id'),
						];
					foreach($engines as $engine) {
						$data['props'] = implode(';', $mod_items) . ';';
						$data['params'] = $differential ? $engine . ';DIFFERENTIAL:да;' : $engine . ';';
						// $this->j($data,0);
						$_mod = $this->get_mod($data)[0]->PRODUCT;
						// $this->j($_mod);
						$product['mod'][] = [
							'price' => $_mod->PRICE->RESULT_PRICE->DISCOUNT_PRICE,
							'name' => htmlspecialchars($_mod->NAME),
							'sku' => $_mod->PROPERTIES->CML2_ARTICLE->VALUE,
							'engine' => $_mod->PROPERTIES->ENGINE->VALUE,
							'capacity' => $_mod->PROPERTIES->CAPACITY->VALUE,
							'power' => $_mod->PROPERTIES->POWER->VALUE,
							'img' => $this->site . $_mod->IMAGES[0]->LARGE_IMAGE->SRC,
						];
					}
					
				}
				// $this->j($product);continue;
				$product['props'] = [];
				$props = [];
				
				$_props = pq('#elementProperties table tr');
				foreach($_props as $key => $prop) {
					$props[$key] = [
					pq($prop)->find('td:eq(0)')->text(),
					pq($prop)->find('td:eq(1)')->text()
					];
				}	
				
				foreach($props as $prop) {
					
					$prop_name = trim($prop[0]);
					if( !array_key_exists($prop_name, $props_aliases) ) {
						continue;
					}
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					
					$prop_val = trim($prop[1]);
					// $prop_val = preg_replace('/\s(мм|л|кг|км\/час|см2)$/', '', $prop_val);
					
					if($category == 'Снегоуборщики (снегоуборочная техника)' && $prop_name == 'Тип топлива') {
						$product['is_petrol'] = false ;
						// continue;
					}
					if($prop_name == 'Тип перемещения') {
						$product['mov_type'] = $prop_val;
						// continue;
					}
					if($prop_name == 'Ширина гусеницы (мм)') {
						$product['width_gus'] = $prop_val;
					}
					if($prop_name == 'ВИДЕО О КОМПАНИИ') {
						continue;
					}
					if($prop_name == 'Элемент каталога') {
						continue;
					}
					if($prop_name == 'ID поста блога для комментариев') {
						continue;
					}
					if($prop_name == 'Прочие') {
						continue;
					}
					if($prop_name == 'Артикул') {
						$product['model'] = $product['sku']  = $prop_val;
						continue;
					}
					if($prop_name == 'Атикул') {
						$product['model'] = $product['sku']  = $prop_val;
						continue;
					}
					$product['props'][$prop_name] = [$prop_name, $prop_val];
				}
				// $this->j($product);continue;


				switch($category) {
				
					case ('Бензиновые снегоуборщики') :
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики ' . $product['manufacturer'];
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики бензиновые';
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики колесные';
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики самоходные';
						break;
				
					case ('Электрические снегоуборщики') :
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики ' . $product['manufacturer'];
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики электрические';
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики колесные';
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики самоходные';
						break;
				
					case ('Аккумуляторные снегоуборщики') :
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики ' . $product['manufacturer'];
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики аккумуляторные';
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики колесные';
						$product['vendor_category'][] = 'Снегоуборщики@@Снегоуборщики самоходные';
						break;
				
					case ('Тракторы') :
						$product['vendor_category'][] = 'Садовая техника@@Тракторы садовые@@Тракторы садовые ' . $product['manufacturer'] ;
						break;
				
					case ('Аккумуляторные газонокосилки') :
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Газонокосилки ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Аккумуляторные газонокосилки';
						break;
				
					case ('Бензиновые газонокосилки') :
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Газонокосилки ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Бензиновые газонокосилки';
						break;
				
					case ('Электрические газонокосилки') :
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Газонокосилки ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Газонокосилки@@Электрические газонокосилки';
						break;
				
					case ('Аэраторы, вертикутеры, скарификаторы') :
						$product['vendor_category'][] = 'Садовая техника@@Аэраторы, вертикутеры, скарификаторы@@' . $product['manufacturer'] ;
						break;
				
					case ('Аккумуляторные воздуходувки') :
						$product['vendor_category'][] = 'Садовая техника@@Воздуходувки@@Воздуходувки ' . $product['manufacturer'] ;
						$product['tag'][] = 'Аккумуляторный';
						break;
				
					case ('Бензиновые воздуходувки') :
						$product['vendor_category'][] = 'Садовая техника@@Воздуходувки@@Воздуходувки ' . $product['manufacturer'] ;						$product['tag'][] = 'Бензиновый';
						break;
				
					case ('Электрические высоторезы') :
						$product['vendor_category'][] = 'Садовая техника@@Высоторезы@@Высоторезы ' . $product['manufacturer'] ;
						$product['tag'][] = 'Электрический';
						break;
				
					case ('Аккумуляторные высоторезы') :
						$product['vendor_category'][] = 'Садовая техника@@Высоторезы@@Высоторезы ' . $product['manufacturer'] ;
						$product['tag'][] = 'Аккумуляторный';
						break;
				
					case ('Аккумуляторные кусторезы') :
						$product['vendor_category'][] = 'Садовая техника@@Кусторезы@@Кусторезы ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Кусторезы@@Аккумуляторные кусторезы';
						break;
				
					case ('Электрические кусторезы') :
						$product['vendor_category'][] = 'Садовая техника@@Кусторезы@@Кусторезы ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Кусторезы@@Электрические кусторезы';
						break;
				
					case ('Мотоблоки') :
						$product['vendor_category'][] = 'Садовая техника@@Мотоблоки@@Мотоблоки ' . $product['manufacturer'] ;
						break;
				
					case ('Аккумуляторные мотокультиваторы') :
						$product['vendor_category'][] = 'Садовая техника@@Мотокультиваторы@@Мотокультиваторы ' . $product['manufacturer'] ;
						$product['tag'][] = 'Аккумуляторный';
						break;
				
					case ('Бензиновые мотокультиваторы') :
						$product['vendor_category'][] = 'Садовая техника@@Мотокультиваторы@@Мотокультиваторы ' . $product['manufacturer'] ;
						$product['tag'][] = 'Бензиновый';
						break;
				
					case ('Электрические культиваторы') :
						$product['tag'][] = 'Электрический';
						$product['vendor_category'][] = 'Садовая техника@@Мотокультиваторы@@Мотокультиваторы ' . $product['manufacturer'] ;
						break;
				
					case ('Электрические мотокосы') :
						$product['vendor_category'][] = 'Садовая техника@@Триммеры@@Триммеры ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Триммеры@@Электрические триммеры' ;
						break;
				
					case ('Бензиновые мотокосы') :
						$product['vendor_category'][] = 'Садовая техника@@Триммеры@@Триммеры ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Триммеры@@Бензиновые триммеры' ;
						break;
				
					case ('Бензиновые пилы') :
				
					case ('Бензопилы') :
						$product['vendor_category'][] = 'Садовая техника@@Цепные пилы@@Пилы ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Цепные пилы@@Бензиновые пилы' ;
						break;
				
					case ('Аккумуляторные пилы') :
						$product['vendor_category'][] = 'Садовая техника@@Цепные пилы@@Пилы ' . $product['manufacturer'] ;
						$product['vendor_category'][] = 'Садовая техника@@Цепные пилы@@Аккумуляторные пилы' ;
						break;
				
					case ('Подметальные машины') :
						$product['vendor_category'][] = 'Садовая техника@@Подметальные машины@@Подметальные машины ' . $product['manufacturer'] ;
						break;
				
					case ('Аккумуляторные опрыскиватели') :
						$product['vendor_category'][] = 'Садовая техника@@Опрыскиватели@@Опрыскиватели ' . $product['manufacturer'] ;
						break;
				}
				
				if( !isset($product['vendor_category']) || !count($product['vendor_category']) ) {
					$this->j('Нет категории ' . $product['category'],0);
					$this->j($product['link']);
					$this->j($product);
				}
				$product['tag'] = array_unique($product['tag']);
				$good_doc->unloadDocument();
				$products = [];
				if(count($product['mod'])) {
					foreach ( $product['mod'] as $prod_mod ) {
						$product['price'] = $prod_mod['price'] ?? $product['price'];
						$product['name'] = $prod_mod['name'] ?? $product['name'];
						$product['sku'] = $product['model'] = $prod_mod['sku'] ?? $product['sku'];
						$product['img'][0] = $prod_mod['img'] ?? $product['img'][0];
						$product['props']['Двигатель'] = isset($prod_mod['engine']) ? ['Двигатель', $prod_mod['engine']] : null;
						$product['props']['Рабочий объём, см3'] = isset($prod_mod['capacity']) ? ['Рабочий объём, см3', $prod_mod['capacity']] : null;
						$product['props']['Мощность, л.с.'] = isset($prod_mod['power']) ? ['Мощность, л.с.', $prod_mod['power']] : null;
						$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | Цена, характеристики, описание, отзывы';
						$product['h1'] = $product['name'];
						$products[] = $product;
						
					}
				}
				else {
					$products[] = $product;
				}
				foreach($products as $_prods ){
					$goods = [];
					if(file_exists(static::CACHE_FILE)){
						$goods = unserialize(file_get_contents(static::CACHE_FILE));
					}
					
					$goods[] = $_prods;
					file_put_contents(static::CACHE_FILE, serialize($goods));
				
				}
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
			
		}
		
		public function get_mod($data) {
			$ch = curl_init($this->site . '/local/templates/.default/components/dresscode/catalog.item/detail/ajax.php');
			curl_setopt($ch, CURLOPT_POST, 1);
			curl_setopt($ch, CURLOPT_POSTFIELDS,$data);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
			$result = curl_exec($ch);
			curl_close($ch);
			// $this->j($result);
			return json_decode($result);
		}
		
	}
	
	$Parser = new MobilkParser('mobilk.ru', 'https://mobilk.ru');
	
	$Parser->exec();
