<?php
	
	require '../Parser.php';
	
	class HideaParser extends Parser {
		
		public function grab(){
			
			$needle_cats = [
			
			'/product-category/2-h-taktnyie-dvigateli/',
			'/product-category/4-h-taktnyie-dvigateli/',
			'/product-category/motory-efi/',
			
			];
			
			foreach($needle_cats as $cat) {
			
				// sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			
			$doc = phpQuery::newDocumentHtml($this->_file_get_contents($cat_url));
			$this->j('Категория ' . $cat_url, 0 );
			
			foreach(pq('.products li a') as $product_item) {
			
				$product = [];	
				$product['link'] = pq($product_item)->attr('href');
				// $product['link'] = 'https://hidea-russia.ru/motor/hdf9-9hes-ib-hdf15hes-ib/';
				
				// sleep(1);
				
				$good_doc = phpQuery::newDocumentHtml($this->_file_get_contents($product['link']));
				$this->j($product['link'], 0);
				
				$price = pq('.summary .price .woocommerce-Price-amount');
				$price->find('span')->remove();
				$product['price'] = preg_replace('/[\D]/', '', $price->text());
				
				if(!$product['price']) {
				
					$good_doc->unloadDocument();
					continue;
				
				}
				
				$product['model'] = pq('.product_title')->text();
				$product['name']  = $product['model'];
				$product['title'] = 'Купить ' . $product['name']  . ' в Новосибирске | Цена, характеристики, описание, отзывы';
				$product['h1'] = $product['name'];
				$product['stock'] = 1;
				$product['vendor'] = $this->vendor;
				pq('.woocommerce-product-details__short-description')->find('span[style$="#ff0000;"]')->remove();
				$short_description = trim(preg_replace('/Предзаказ.*/', '', pq('.woocommerce-product-details__short-description')->text()));
				
				$product['short_description'] = $short_description;
				
				$product = array_map('trim', $product);
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.woocommerce-product-gallery__image a') as $img)	{
					
					if(++$count_imgs > 10){
						break;
					}
					file_exists('.img') || mkdir('.img', 0777);
					// die(file_get_contents(pq($img)->attr('href')));
					$_hash_img_name = '.img/'.base64_encode(pq($img)->attr('href'));
					file_put_contents($_hash_img_name, file_get_contents(pq($img)->attr('href')));
					$product['img'][] = $_hash_img_name;
				}
				
				
				// поиск атрибутов
				$props_aliases = [
					'Рабочий объем, см3'=>'Рабочий объём двигателя, см3',
					'Объем двигателя'=>'Рабочий объём двигателя, см3',
					'Объём, см.куб'=>'Рабочий объём двигателя, см3',
					'Объём цилиндров рабочий, см. куб.'=>'Рабочий объём двигателя, см3',
					'Сухой вес, кг'=>'Вес (кг)',
					'Полная масса, кг'=>'Вес (кг)',
					'Вес'=>'Вес (кг)',
					'Система охлаждения'=>'Охлаждение',
					'Запуск'=>'Запуск двигателя',
					'Система зажигания'=>'Зажигание',
					'Кол-во цилиндров'=>'Количество цилиндров',
					'Кол-во цилиндров, шт.'=>'Количество цилиндров',
					'Максимальные обороты об/мин'=>'Максимальные обороты двигателя, об/мин',
					'Максимальное количество оборотов'=>'Максимальные обороты двигателя, об/мин',
					'Макс. обороты'=>'Максимальные обороты двигателя, об/мин',
					'Максимальная мощность, л.с. (кВт)'=>'Мощность мотора, л.с.',
					'Мощность, л.с./кВт'=>'Мощность мотора, л.с.',
					'Мощность'=>'Мощность мотора, л.с.',
					'Управление'=>'Система управления',
					'Тип управления'=>'Система управления',
				];
				
				$product['props'] = [];
				$props = [];
				
				$_props = pq('#tab-description table tr');
				if(!$_props->length) {
					if( pq('#tab-description h2,#tab-description h3')->length ) {
						$product['description'] = pq('#tab-description p:eq(0)')->html();
						
						$props = pq('#tab-description p:eq(1)');
					}
					$props = [];
				} else {
					foreach($_props as $key => $prop) {
						pq($prop)->find('span')->remove();
						$props[$key] = [
						pq($prop)->find(':eq(0)')->text(),
						pq($prop)->find(':eq(1)')->text()
						];
					}
				}
				
				$product['manufacturer'] = 'HIDEA';
				
				foreach($props as $prop) {
					// $this->j($props);
					$prop_name = strip_tags(trim($prop[0]));
					if( !array_key_exists($prop_name, $props_aliases) ) {
						continue;
					}
					$prop_name = $props_aliases[$prop_name] ?? $prop_name;
										
					$prop_val = trim($prop[1]);
					
					if($prop_name == 'Тип двигателя') {
						continue;
					}
					if($prop_name == 'Передаточное отношение') {
						continue;
					}
					
					if(in_array($prop_name,['Высота транца', 'Вес (кг)', 'Рабочий объём двигателя, см3', 'Максимальные обороты двигателя, об/мин'])) {
						$prop_val = intval($prop_val);
					}
					
					if($prop_name == 'Мощность мотора, л.с.') {
						if(strpos($prop_val, 'кВт') !== false) {
							$prop_val = round(intval($prop_val) * 1.35962, 2);
						}
						$prop_val = floatval(preg_replace('/\([^)]*\)/', '', $prop_val));
					}
					
					
					$product['props'][] = [$prop_name, $prop_val];
				}
				
				$product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы ' . $product['manufacturer'];
				
				foreach(pq('.product_meta a') as $cat) {
					
					switch(pq($cat)->text()) {
						case ('4-х тактные моторы') : $product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы четырехтактные';
							break;
						case ('2-х тактные моторы') : $product['vendor_category'][] = 'Лодочные моторы@@Лодочные моторы двухтактные';
							break;
						case ('Моторы EFI (инжекторные)') : $product['vendor_category'][] = 'Лодочные моторы@@Инжекторные моторы (EFI)';
							break;
					}
				
				}
				
				if( !isset($product['vendor_category']) || !count($product['vendor_category']) ) {
					$this->j('Нет категории ' . $product['category'],0);
					$this->j('Нет категории ' . $product['link']);
					$this->j($product);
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
			$next_page = $doc->find('.page-numbers .next');
			if($next_page->length){
				$href = $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
		public static function _file_get_contents ( $url, $post = null ) {
			
			$ch = curl_init( $url );
			if ($post) {
				curl_setopt($ch, CURLOPT_POST, 1);
				curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post, '', '&'));
			}
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
			curl_setopt($ch, CURLOPT_MAXREDIRS, 2);
			curl_setopt($ch, CURLOPT_COOKIEFILE, __DIR__ . '/cookie.txt');
			curl_setopt($ch, CURLOPT_COOKIEJAR, __DIR__ . '/cookie.txt');
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_setopt($ch, CURLOPT_HEADER, false);
			$html = curl_exec($ch);
			curl_close($ch);	
			
			return $html;
			
		}
		
	}
	
	$Parser = new HideaParser('hidea-russia.ru', 'https://hidea-russia.ru');
	
	$Parser->exec();
