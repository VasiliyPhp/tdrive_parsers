<?php
	
	require '../Parser.php';
	
	class SnegoxodParser extends Parser {
		
		private $props = [];
		
		public function grab(){

			$needle_cats = [
			
			'/catalog/moto-tows/burlak-m/',
			'/catalog/caiman/',
			'/catalog/minisnegoxody/',
			// '', 
			
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
			// $this->j($this->props);
			
		}
		
		private function get_content ($cat_url) {
			$this->j('Категория ' . $cat_url, 0);
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			// $this->j(pq($doc)->__toString());
			
			foreach(pq('ul[data-productes] .title>a, #mse2_results .title>a') as $product_item) {
				
				
				$product = [];
				$product['link'] = $this->site . pq($product_item)->attr('href');
				$this->j($product['link'], 0);
				// sleep(1);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($product['link']));
				// $this->j($good_doc->__toString());
				
				$price = intval(preg_replace('/\D/', '', pq('#price')->text()));
				
				$product['price'] = $price;
				
				if(!$product['price']) {
					$this->j('нет цены - ' . $product['link'],0);
					// $good_doc->unloadDocument();
					// continue;
				
				}
				
				
				$product['manufacturer'] = 'Бурлак';
				$product['name'] = pq('#breadcrumb li:last')->text();
				$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
				$product['h1'] = $product['name'];
				$product['short_description'] = pq('h2.yagla-144482')->text();
				
				$product['vendor'] = $this->vendor;
				
				pq('#description')->remove();
				
				foreach( pq('.text-block a') as $_a ) {
					pq( $_a )->replaceWith(pq( $_a )->text());
				}
				
				$description = pq('.text-block');
				
				$product['description'] = str_replace('Страница со списком дилеров', '', $description->html());
				$product['description'] .=  pq('#tech table')->html();
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('#photo a') as $img)	{

					if( ++$count_imgs > 10 ){
						break;
					}
					
					$product['img'][] = $this->site . pq($img)->attr('href');
				}
				
				$product['img'] = array_unique($product['img']);
				
				if(!count($product['img'])) {
					$this->j('нет картинки - ' . $product['link'], 0);
					$good_doc->unloadDocument();
					continue;
				}
				$product['category'] = $category = pq('#breadcrumb a:last')->text();
				
				
				// поиск модификаций
				$id = pq('input[name="id"]')->val();
				$msal_key = pq('input#msal_hash')->val();
				$token;
				$match = '';
				foreach( pq('script') as $script ) {
					$script_content = pq($script)->text();
					// continue;
					// preg_match( '/name="token"\s+value="([\"]+)"/', $script_content, $match);
					preg_match( '/name="token"\s+value="([^"]+)"/', $script_content, $match);
					if(count($match)) {
						$token = $match[1];
					}
				}
				
				$mods = [];
				foreach ( pq('#option_vatt option') as $mod ) {
					$data = compact('id', 'msal_key', 'token');
					$data['options[vatt]'] = pq($mod)->val();
					$data['count'] = 1;
					$data['action'] = 'modification/get';
					$data['ctx'] = 'web';
					$data['org'] = '';
					$mods = $this->get_mods($data);
					$product['mod'][] = [
							'price' => $mods->data->modification->price,
							'name' => $mods->data->modification->name,
							'h1' => $mods->data->modification->name,
						];
				}
				
				// $this->j($product); continue;
				// поиск атрибутов
				$props_aliases = [
					'- длина, мм'=>'Длина, см',
					'- ширина, мм'=>'Ширина, см',
					'Высота транца, (мм)'=>'Высота транца, мм',
					'Грузоподъемность, кг'=>'Грузоподъемность, кг',
					'Масса перевозимого груза, кг не более:'=>'Грузоподъемность, кг',
					'Масса перевозимого груза'=>'Грузоподъемность, кг',
					'Гусеница, мм'=>'Ширина гусеницы (мм)',
					'Двигатель, л.с.'=>'Мощность мотора, л.с.',
					'Двигатель'=>'Двигатель',
					'Клиренс, мм'=>'Клиренс, мм',
					'Клиренс, мм*'=>'Клиренс, мм',
					'Максимальная рекомендованная скорость'=>'Макс. скорость, км/ч',
					'Максимальная рекомендуемая скорость'=>'Макс. скорость, км/ч',
					'Максимальная скорость'=>'Макс. скорость, км/ч',
					'Максимальная скорость по суше, км/ч'=>'Максимальная скорость по суше, км/ч',
					'Максимальные обороты двигателя, (об/мин)'=>'Максимальные обороты двигателя, об/мин',
					'Объем двигателя (см3)'=>'Рабочий объём двигателя, см3',
					'Габаритные размеры (ДхШхВ), мм:'=>'Габаритные размеры, мм',
					'Масса, кг'=>'Вес (кг)',
					'Сухая масса, кг'=>'Вес (кг)',
					'Масса (сухая, без волокуши), кг'=>'Вес (кг)',
					'Тип системы зажигания'=>'Зажигание',
					'Тип управления'=>'Система управления',
					'Ширина гусеницы, мм'=>'Ширина гусеницы (мм)',
					'Ширина гусеницы , мм'=>'Ширина гусеницы (мм)',
				];
				
				$product['props'] = [];
				$props = [];
				
				$_props = pq('#tech table tr');
				
				foreach($_props as $key => $prop) {
					$props[$key] = [
					pq($prop)->find('td:eq(0)')->text(),
					pq($prop)->find('td:eq(1)')->text()
					];
				}
				foreach($props as $prop) {
					$prop_name = trim(str_replace('&nbsp;', '', $prop[0]));
					$prop_val = trim(str_replace('&nbsp;', '', $prop[1]));
					// echo ord($prop_val); die;
					if( !$prop_name || !$prop_val || ord($prop_val) == 194  || ord($prop_name) == 194 ) {
						continue;
					}
					
					if( !array_key_exists($prop_name, $props_aliases) ) {
						continue;
					}
					$this->props[] = $prop_name;
					$this->props = array_unique($this->props);
					// continue;
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
					if( strpos(mb_strtolower($prop_name), 'скорость') !== false ) {
						$prop_val = str_replace(['км/час.', 'км/час', 'км/ч'], '', $prop_val);
					}
					
					if( in_array($prop_name, ['Длина, см','Ширина, см'] ) ) {
						$prop_val = (int)$prop_val / 10;
					}
					if( $prop_name == 'Грузоподъемность, кг' ) {
						$prop_val = (int)$prop_val;
					}
					
					if( in_array( $prop_name, array_values($props_aliases)) ) {
						$product['props'][$prop_name] = [$prop_name, $prop_val];
					}
				}
				
				// continue;
				// $this->j($product);
				
				$col_props = array_column($product['props'], 1, 0);
				
				switch($category) {
				
					case ('Мотобуксировщики') :
						
						$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики ' . $product['manufacturer'];
						if(isset($col_props['Мощность мотора, л.с.']) && intval($col_props['Мощность мотора, л.с.']) == 15 ) {
							$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики 15 л.с.';
						}
						if(isset($col_props['Ширина гусеницы (мм)']) && intval($col_props['Ширина гусеницы (мм)']) == 500 ) {
							$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики 500мм';
						}
						break;
						
					case ('Миниснегоходы') :
						
						$product['vendor_category'][] = 'Мототехника@@Снегоходы@@Снегоходы ' . $product['manufacturer'];
					
						break;
				
					case ('Вездеходы') :
						
						$product['vendor_category'][] = 'Мототехника@@Вездеходы@@Вездеходы ' . $product['manufacturer'];
						
						break;
				
				}
				
				
				if( !isset($product['vendor_category']) || !count($product['vendor_category']) ) {
					$this->j('Нет категории ' . $product['category'],0);
					$this->j($product['link']);
					$this->j($product);
				}
				// $this->j($product);
				
				$good_doc->unloadDocument();
				$products = [];
				if( count($product['mod']) > 1 ) {
					foreach ( $product['mod'] as $prod_mod ) {
						$product['price'] = $prod_mod['price'] ?? $product['price'];
						$product['name'] = $prod_mod['name'] ?? $product['name'];
						$product['model'] = $prod_mod['name'];
						$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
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
			$next_page = $doc->find('.page-link.-next');
			if($next_page->length){
				$href = $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
		private function get_mods($data) {
			// $this->j($data,0);
			$ch = curl_init($this->site . '/assets/components/msoptionsprice/action.php');
			curl_setopt($ch, CURLOPT_POST, 1);
			curl_setopt($ch, CURLOPT_POSTFIELDS,$data);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
			$result = curl_exec($ch);
			curl_close($ch);
			// $this->j(json_decode($result), 0);
			return json_decode($result);
		}
		
	}
	
	$Parser = new SnegoxodParser('snegoxod.ru', 'https://snegoxod.ru');
	
	$Parser->exec();
