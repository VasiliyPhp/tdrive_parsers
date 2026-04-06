<?php
	
	require '../Parser.php';
	require '../vendor/JSON.php';
	
	class WelsParser extends Parser {
		
		private $props; 
		
		public function grab(){
			
			$needle_cats = [
			
			'/category/mototsikly/',
			
			'/category/kvadrotsikly/',
			
			'/category/pitbayki/',
			
			'/category/snegokhody/',
			
			'/category/elektrosamokaty/',
			
			'/category/skutery/',
			
			];
			
			foreach($needle_cats as $cat) {
				
				// sleep(1);
				$this->get_content($this->site . $cat);
			}
			// $this->j($this->props);
			
		}
		
		private function get_content ($cat_url) {
			$this->j('категория ' . $cat_url,0);
			$doc = phpQuery::newDocumentHtml($this->_file_get_contents($cat_url));
			// echo pq('.catalog1  .item-parent .item-title a'); die;
			foreach(pq('.catalog1  .item-parent .item-title a') as $product_item) {
				$this->get_product_content( pq($product_item)->attr('href'), true);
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
		
		private function get_product_content( $href, $find_offers = true ) {
			
			$product = [];
			
			$product['href'] = $href;
			$product['link'] = $this->site . $product['href'];
			$this->j($product['link'], 0);
			// sleep(1);
			
			$good_doc = phpQuery::newDocumentHtml($this->_file_get_contents($product['link']));
			
			$product['name'] = htmlspecialchars(trim(pq('#navigation [itemprop="name"]:last ')->remove()->text()));
			$product['h1 '] = $product['name'];
			$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
			$price = (pq('[itemprop="price"]')->attr('content'));
			$product['price'] = intval($price);
						
			if(!$product['price']) {
				// $this->j($product, 0);
				$this->j($product['link'] . ' нет цены', 0);
				// $good_doc->unloadDocument();
				// continue;
			}
			$product['manufacturer']  = 'Wels';
			
			$product['category'] = $category = trim(pq('#navigation [itemprop="name"]:last ')->remove()->text());
			
			$product['model'] = $product['sku'] = pq('.article__value')->text();
			
			$product['vendor'] = $this->vendor;
			
			// $this->j($product);
						
			$description = pq('.content[itemprop="description"]');
			
			foreach( pq('a', $description) as $_a) {
				pq($_a)->attr('rel', 'nofollow');
				pq($_a)->attr('target', '_blank');
			}
			
			$product['description'] = $description->html();
			
			$product = array_map('trim', $product);
			
			// $this->j($product);
			$product['img'] = [];
			
			$count_imgs = 0;
			foreach(pq('.product-detail-gallery__container [id^=photo-] a') as $img)	{
				
				if( count($product['img']) > 10 ){
					break;
				}
				$product['img'][] = $this->site . pq($img)->attr('href');
				$product['img'] = array_unique($product['img']);
			}
			
			// поиск модификаций
			$product['mod'] = [];
			preg_match('/new JCCatalogElement\((.+)\);/', $good_doc->html(), $matches);
			$json = new Services_JSON();
			$_offers = isset($matches[1]) ? $json->decode($matches[1]) : [];
			$_offers = $_offers->OFFERS ?? [];
			unset($json);
			foreach($_offers as $_offer) {
				// $this->j($_offer,0);
				$_img = [];
				foreach($_offer->SLIDER as $img) {
					
					if( count($_img) > 10 ){
						break;
					}
					$_img[] = $this->site . $img->BIG->src;
					$_img = array_unique($_img);
				}
				// if(!$_offer->PRICE->VALUE) {
					// $this->j($product['link'], 0);
					// $this->j($_offers);
				// }
				$product['mod'][] = [
					'name' => htmlspecialchars(trim($_offer->NAME)),
					'sku' => strip_tags(str_replace('Артикул: ', '', $_offer->ARTICLE_SKU)),
					'img' => $_img,
					'price' => $_offer->PRICE->VALUE ?? 0,
				];
			}
			
			if(!count($product['img'])) {
				$this->j($product['link'] . ' нет картинок', 0);
				// $good_doc->unloadDocument();
				// continue;
			}
			
			
			// $this->j($product);
			
			
			// поиск атрибутов
			$props_aliases = [
			'Масса (сухой вес)'=>'Вес (кг)',
			'Масса'=>'Вес (кг)',
			'Высота транца, (мм)'=>'Высота транца, мм',
			'Модель двигателя'=>'Модель двигателя',
			'Система подачи топлива'=>'Система подачи топлива',
			'Карбюратор'=>'Карбюратор',
			'Запуск двигателя'=>'Запуск двигателя',
			'Кол-во цилиндров'=>'Количество цилиндров',
			'Максимальная мощность'=>'Мощность мотора, л.с.', // для лодок
			'Максимальные обороты, об/мин'=>'Максимальные обороты двигателя, об/мин',
			'Мощность двигателя'=>'Мощность мотора, л.с.',
			'Объем двигателя'=>'Рабочий объём двигателя, см3',
			'Размер колёс'=>'Размер колёс',
			'Высота по седлу (мм)'=>'Высота по седлу (мм)',
			'Колесная база'=>'Колесная база, мм',
			'Колесные диски'=>'Колесные диски',
			'Трансмиссия'=>'Трансмиссия',
			'Тормоза передний и задний'=>'Тормоза передние/задние',
			'Ограничитель скорости'=>'Ограничитель скорости',
			'Возраст'=>'Возраст',
			'Вилка'=>'Вилка',
			'Привод'=>'Привод',
			'Зажигание'=>'Зажигание',
			'Подвеска передняя'=>'Подвеска передняя',
			'Передняя подвеска'=>'Подвеска передняя',
			'Подвеска задняя'=>'Подвеска задняя',
			'Задняя подвеска'=>'Подвеска задняя',
			'Система запуска'=>'Запуск двигателя',
			'Электростартер'=>'Электростартер',
			'Охлаждение'=>'Охлаждение',
			'Число тактов'=>'Количество тактов',
			'Число цилиндров'=>'Количество цилиндров',
			'Охлаждение двигателя'=>'Охлаждение',
			'Тип двигателя'=>'Тип двигателя',
			'Управление'=>'Система управления',
			'Длина'=>'Длина (мм)',
			'Высота'=>'Высота (мм)',
			'Ширина'=>'Ширина (мм)',
			'Грузоподъемность'=>'Грузоподъемность, кг',
			'Ширина гусеницы мм.'=>'Ширина гусеницы (мм)',
			'Длина гусеницы'=>'Длина гусеницы (мм)',
			'Длина лыжи'=>'Длина лыжи (мм)',
			'Ширина лыжи'=>'Ширина лыжи (мм)',
			'Объем топливного бака (л)'=>'Топливный бак (л)',
			'Объем бензобака'=>'Топливный бак (л)',
			'Макс.скорость'=>'Максимальная скорость, км/ч',
			];
			
			$product['props'] = [];
			$props = [];
			
			$_props = pq('.char .cell_name');
			foreach($_props as $key => $prop) {
				$props[$key] = [
				pq($prop)->text(),
				pq($prop)->next()->text()
				];
			}	
			
			foreach($props as $prop) {
				$prop_name = trim($prop[0]);
				$prop_val = trim($prop[1]);
				// $prop_val = preg_replace('/\s(мм|л|кг|км\/час|см2)$/', '', $prop_val);
				// $this->props[] = $prop_name;
				// $this->props = array_unique($this->props);
				// continue;
				$prop_name = $props_aliases[$prop_name] ?? $prop_name;
				if( !in_array($prop_name, array_values( $props_aliases) ) ) {
					continue;
				}
				if( $prop_name == 'Топливный бак (л)') {
					$prop_val = floatval($prop_val);
				}
				if( in_array($prop_name, [
					'Рабочий объём двигателя, см3', 
					'Мощность мотора, л.с.', 
					'Максимальная скорость, км/ч', 
					'Вес (кг)', 
					'Высота по седлу (мм)', 
					'Колесная база, мм', 
					'Длина (мм)',
					'Высота (мм)',
					'Ширина (мм)',
				]) ) {
					$prop_val = intval($prop_val);
				}
				
				$product['props'][] = [$prop_name, $prop_val];
			}
			// $this->j($product);
			// return;
			
			$product['vendor_category'] = [];
			switch($category) {
				
				case ('Мотоциклы') :
				$product['vendor_category'][] = 'Мототехника@@Мотоциклы и скутеры@@Мотоциклы@@Мотоциклы ' . $product['manufacturer'] ;
				break;
				
				case ('Питбайки') :
				$product['vendor_category'][] = 'Мототехника@@Мотоциклы и скутеры@@Мотоциклы@@Питбайки';
				$product['vendor_category'][] = 'Мототехника@@Мотоциклы и скутеры@@Мотоциклы@@Мотоциклы ' . $product['manufacturer'] ;
				break;
				
				case ('Квадроциклы') :
				$product['vendor_category'][] = 'Мототехника@@Квадроциклы@@Квадроциклы ' . $product['manufacturer'] ;
				break;
				
				case ('Снегоходы') :
				$product['vendor_category'][] = 'Мототехника@@Снегоходы@@Снегоходы ' . $product['manufacturer'] ;
				break;
				
				case ('Электросамокаты') :
				$product['vendor_category'][] = 'Электротранспорт@@Электросамокаты@@Электросамокаты ' . $product['manufacturer'] ;
				break;
				
				case ('Скутеры') :
				$product['vendor_category'][] = 'Мототехника@@Мотоциклы и скутеры@@Скутеры@@Скутеры ' . $product['manufacturer'] ;
				break;
				
			}
			if(!count($product['vendor_category'])) {
				$this->j($product,0);
				$this->j('Нет категории у ' . $product['link']);
			}
			
			$good_doc->unloadDocument();
			
			// $this->j($product);
			
			if(count($product['mod'])) {
				foreach ( $product['mod'] as $prod_mod ) {
					$product['price'] = $prod_mod['price'] ?? $product['price'];
					$product['name'] = $prod_mod['name'] ?? $product['name'];
					$product['h1'] = $product['name'];
					$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | цена, характеристики, описание, отзывы';
					$product['sku'] = $product['model'] = $prod_mod['sku'] ?? $product['sku'];
					$product['img'] = count($prod_mod['img']) ? $prod_mod['img'] : $product['img'];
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
		
		private function _file_get_contents ( $url, $post = null ) {
			
			$ch = curl_init( $url );
			if ($post) {
				curl_setopt($ch, CURLOPT_POST, 1);
				curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post, '', '&'));
			}
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_COOKIE, "beget=begetok");
			// curl_setopt($ch, CURLOPT_COOKIEFILE, __DIR__ . '/cookie.txt');
			// curl_setopt($ch, CURLOPT_COOKIEJAR, __DIR__ . '/cookie.txt');
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_setopt($ch, CURLOPT_HEADER, false);
			$html = curl_exec($ch);
			curl_close($ch);	
			
			return $html;
		}
	}
	
	$Parser = new WelsParser('wels.ru', 'https://wels.ru');
	
	$Parser->exec();
