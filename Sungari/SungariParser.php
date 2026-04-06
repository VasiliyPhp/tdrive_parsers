<?php
	
	require '../Parser.php';
	
	class SungariParser extends Parser {
		private $props = [];
		
		public function grab(){
			
			$needle_cats = [
			'/catalog/naduvnye-lodki-pvkh/',
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
				}
			// $this->j($this->props);
			
		}
		
		private function get_content ($cat_url) {
			
			// $this->j('--------------Категория ' . $cat_url, 0);
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			
			foreach(pq('#catalog .productList .product a.name') as $link) {

				// sleep(1);
				
				$product = [];	
				$product['link'] = $this->site . pq($link)->attr('href');
				// $product['link'] = 'https://sungari.ru/catalog/naduvnye-lodki-pvkh/lodki-pod-motor/lodki-taymen-lx-nx-i-rx-pod-motor/lodka-taymen-nx-2800-ndnd-/';
				$this->j($product['link'], 0);
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$price = pq('meta[itemprop="price"]')->attr('content');
				// $price->find('.currency')->remove();
				$product['price'] = intval(preg_replace('/\D/', '', $price));
				
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'],0);
					// $good_doc->unloadDocument();
					// continue;
				
				}
				
				$product['name']  = pq('h1.changeName')->text();
				$product['h1'] = $product['name'];
				$_title = trim(pq('.changeShortDescription h2')->text()) ?? trim($product['name']);
				$product['title'] = 'Купить ' . $_title  . ' в Новосибирске | Цена, характеристики, описание, отзывы';
				pq('.changeShortDescription br,.changeShortDescription h2')->remove();
				$product['short_description'] = pq('.changeShortDescription')->text();
				$product['category'] = $category = pq('#breadcrumbs li a:last')->text();
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				
				$description = pq('.changeDescription')->html();
				
				$product['description'] = $description;
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('#pictureContainer .item a') as $img)	{
					
					if(++$count_imgs > 10){
						break;
					}
					$product['img'][] = $this->site . pq($img)->attr('href');
					$product['img'] = array_unique($product['img']);
				}
				if(!count($product['img']) ) {
					$this->j('нет картинок - ' . $product['link'], 0 );
					$good_doc->unloadDocument();
					continue;
				}
				// $this->j($product);continue;
				
				// Поиск модификаций
				$mods = pq('.elementSkuProperty');
				$product['mod'] = [];
				if($mods->length) {
					$mod_items = [];
					$colors = [];
					foreach( pq('.elementSkuPropertyValue', $mods) as $mod ) {
						$colors[] = pq($mod)->attr('data-name') . ':' . pq($mod)->attr('data-value');
					}
					// $this->j(implode('; ', $mod_items));
					
					$ce = pq('#catalogElement');
					$data = [
						'act'=>'selectSku',
						'level'=>'1',
						'iblock_id' => $ce->attr('data-iblock-id'),
						'prop_id' => $ce->attr('data-prop-id'),
						'product_id' => $ce->attr('data-product-id'),
						'highload' => 'COLOR;',
						];
					foreach($colors as $color) {
						$data['props'] = implode(';', $colors) . ';';
						$data['params'] = $color . ';';
						// $this->j($data,0);
						$_mod = $this->get_mod($data)[0]->PRODUCT;
						// $this->j($_mod->NAME,0);
						$product['mod'][] = [
							'price' => $_mod->PRICE->RESULT_PRICE->DISCOUNT_PRICE,
							'name' => $_mod->NAME,
							'img' => array_map(function ($image) { return $this->site . $image->LARGE_IMAGE->SRC; },  $_mod->IMAGES ),
						];
					}
					
				}
				// $this->j($product['mod']);continue;
				// поиск атрибутов
				$props_aliases = [
					'Общий вес, кг'=>'Вес (кг)',
					'Вес лодки (кг)'=>'Вес (кг)',
					'Вес, кг'=>'Вес (кг)',
					'Высота транца(мм)'=>'Высота транца, мм',
					'Грузоподъемность (кг)'=>'Грузоподъемность, кг',
					'Гарантийный срок, мес'=>'Гарантия',
					'Диаметр баллона (мм)'=>'Диаметр баллона, см',
					'Длина (мм)'=>'Длина, см',
					'Длина кокпита (мм)'=>'Длина кокпита, см',
					'Длина кокпита, мм'=>'Длина кокпита, см',
					'Длина лодки (см)'=>'Длина, см',
					'Мощность (л.с.)'=>'Мощность мотора, л.с.',
					'Мощность мотора (л.с.)'=>'Мощность мотора, л.с.',
					'Максимальная мощность мотора, л.с.'=>'Мощность мотора, л.с.',
					'Пассажировместимость (чел)'=>'Пассажировместимость',
					'Пассажировместимость, чел.'=>'Пассажировместимость',
					'Плотность ткани'=>'Плотность ткани (гр/м2)',
					'Плотность днища, г/м2'=>'Плотность днища (гр/м2)',
					'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
					'Рекомендуемая мощность мотора (л.с.)'=>'Мощность мотора рекомендуемая',
					'Тип дна'=>'Тип днища',
					'Толщина транца (мм)'=>'Толщина транца, мм',
					'Ширина (мм)'=>'Ширина, см',
					'Ширина кокпита (мм)'=>'Ширина кокпита, см',
					'Ширина кокпита, мм'=>'Ширина кокпита, см',
					'Ширина лодки (см)'=>'Ширина, см',
					'Производитель'=>'Производитель',
					'Бренд'=>'Бренд',
					'Киль'=>'Киль',
					'Тип лодки'=>'Тип лодки',
					
				];
				
				$product['props'] = [];
				
				foreach(pq('.detailPropertiesTable tr:not(.cap)') as $prop) {
					
					$prop_name = trim(pq('td:eq(0)', $prop)->text());
					$prop_val = trim(pq('td:eq(1)', $prop)->text());
					
					// $this->props[] = $prop_name;
					// $this->props = array_unique($this->props);
					// continue;
					
					if( !array_key_exists($prop_name, $props_aliases) ) {
						continue;
					}
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					
					if( in_array($prop_name, ['Длина кокпита (максимально) (мм)', 'Длина кокпита (минимально) (мм)', 'Ширина кокпита (максимально) (мм)', 'Ширина кокпита (минимально) (мм)','Вес (грамм)','Длина (мм)','Высота (мм)','Ширина (мм)','Наши предложения','Цвет','Длина в сложенном виде, см','Ширина в сложенном виде, см','Высота в сложенном виде, см','Вместимость, чел.','Особенности','Сбер, тип кредитования','Элемент каталога']) ) {
						continue;
					}
					if( in_array($prop_name, ['Длина кокпита, см', 'Ширина кокпита, см']) ) {
						$prop_val = intval($prop_val) / 10;
					}
					if( $prop_name == 'Производитель' ) {
						$product['manufacturer'] = $prop_val;
						continue;
					}
					if( $prop_name == 'Гарантия' ) {
						$prop_val =  $prop_val . ' мес';
					}
					if( $prop_name == 'Пассажировместимость' ) {
						switch ($prop_val) {
							case ('Одноместные') : 
								$prop_val = 1;
								break;
							case ('Полутораместные') : 
								$prop_val = 1.5;
								break;
							case ('Двухместные') : 
								$prop_val = 2;
								break;
							case ('Трехместные') : 
								$prop_val = 3;
								break;
							case ('Четырехместные') : 
								$prop_val = 4;
								break;
							case ('Пятиместные') : 
								$prop_val = 5;
								break;
							case ('Шестиместные') : 
								$prop_val = 6;
								break;
							case ('Семиместные') : 
								$prop_val = 7;
								break;
							case ('Восьмиместные') : 
								$prop_val = 8;
								break;
						
						}
						
					}
					
					$product['props'][$prop_name] = [$prop_name, $prop_val];
				}
				
				// $this->j($product);
				// continue;
				$col_props = array_column($product['props'], 1, 0);
				$vendor_category = 'Лодки и катера@@Лодки ПВХ';
				if(isset($product['manufacturer']) ){
					if( isset($col_props['Бренд']) && trim($col_props['Бренд']) ) {
						$product['vendor_category'][] = $vendor_category . '@@Лодки ' . $product['manufacturer'] . '@@Лодки ' . $col_props['Бренд'];
					}
					else {
						$product['vendor_category'][] = $vendor_category . '@@Лодки ' . $product['manufacturer'];
					}
					
				} else {
					$product['vendor_category'][] = $vendor_category;
				}
				
				if( isset ($col_props['Тип днища']) && strpos($col_props['Тип днища'], 'Надувное' !== false) ) {
					$product['vendor_category'][] = $vendor_category . '@@Лодки с надувным дном';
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
						
						case '10' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 9,9 л/с';
							break;
							
						case '9,9' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 9,9 л/с';
							break;
							
						case '9.9' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 9,9 л/с';
							break;
							
						case '5' : $product['vendor_category'][] = $vendor_category . '@@Под мотор 5 л/с';
							break;
							
					}
				}
				if( isset($col_props['Киль']) ) {
					 $product['vendor_category'][] = $vendor_category . '@@Килевые';
				}
				if( isset($col_props['Тип лодки']) && $col_props['Тип лодки'] == 'Гребные лодки' ) {
					 $product['vendor_category'][] = $vendor_category . '@@Гребные лодки';
				}
				
				
				if( !isset($product['vendor_category']) || !count($product['vendor_category']) ) {
					$this->j('Нет категории ' . $product['category'],0);
					$this->j('Нет категории ' . $product['link']);
					$this->j($product);
				}
				
				// $this->j($product);
				$good_doc->unloadDocument();
				$products = [];
				if(count($product['mod'])) {
					foreach ( $product['mod'] as $prod_mod ) {
						$product['price'] = $prod_mod['price'] ?? $product['price'];
						$product['name'] = $prod_mod['name'] ?? $product['name'];
						$product['name'] = preg_replace('/\s+/', ' ', $product['name']);
						$product['h1'] = $product['name'];
						$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
						$product['img'] = $prod_mod['img'] ?? $product['img'];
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
			$next_page = $doc->find('#catalog li.bx-pag-next a');
			if($next_page->length){
				$href = $this->site . $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
		public function get_mod($data) {
			$ch = curl_init($this->site . '/bitrix/components/dresscode/catalog.item/templates/detail/ajax.php');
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
	
	$Parser = new SungariParser('sungari.ru', 'https://sungari.ru');
	
	$Parser->exec();
