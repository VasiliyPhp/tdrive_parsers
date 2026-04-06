<?php
	
	require '../Parser.php';
	
	class XMotorsParser extends Parser {
		
		public function grab(){
			
			$needle_cats = [
			'/snegohody/brand-is-promax',
			'/motobuksirovshiki/brand-is-snow-dog',
			'/motobuksirovshiki/brand-is-ikudzo-japan',
			'/motobuksirovshiki/brand-is-opti-max-premium-series',
			];
			
			foreach($needle_cats as $cat) {
				
				sleep(1);
				
				$this->get_content($this->site . $cat);
			}
			
		}
		
		private function get_content ($cat_url) {
			
			$doc = phpQuery::newDocumentHtml(file_get_contents($cat_url));
			
			$links = pq('a.catalog_section_list_name');
			
			foreach($links as $link) {
				
				if( strpos($cat_url, 'promax') !== false) {
					if(!preg_match('/(YAKUT|SNOWBEAR)/i', pq($link)->text())){
						continue;
					}					
				}
				$product = [];	
				
				sleep(1);
				
				$good_doc = phpQuery::newDocumentHtml(file_get_contents($this->site . pq($link)->attr('href')));
				// $this->j($good_page->__toString());
				$product['price'] = str_replace(' ', '', pq('.base_price>.price>span')->text());
				if(!$product['price']) {
				
					$good_doc->unloadDocument();
					continue;
				
				}
				$product['name']  = pq('section.bread .bx-breadcrumb-item')->text();
				$product['model'] = $product['name'];
				$product['h1'] = $product['name'];
				$product['stock'] = 1;
				
				$product = array_map('trim', $product);
				
				if(strpos($cat_url, 'promax') !== false){
					$product['manufacturer'] = 'Promax';
					$product['vendor_category'][] = 'Снегоходы@@Снегоходы Promax';
				}
				elseif(strpos($cat_url, 'snow-dog') !== false){
					$product['manufacturer'] = 'Snow dog';
					$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики Snow dog';
				}
				elseif(strpos($cat_url, 'ikudzo') !== false){
					$product['manufacturer'] = 'Ikudzo';
					$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики Ikudzo';
				}
				elseif(strpos($cat_url, 'opti-max-premium') !== false){
					$product['manufacturer'] = 'Opti max';
					$product['vendor_category'][] = 'Мотобуксировщики, мотособаки@@Мотобуксировщики Opti max';
				}
				
				$product['vendor'] = $this->vendor;
				$vendor_category = [];
				
				/* foreach(pq('section.bread li>a>span') as $bread_item){
					
					$breadcrumb_text = trim(pq($bread_item)->text());
					if($breadcrumb_text != 'Главная'){
					$vendor_category[] = isset($aliases[$breadcrumb_text]) ? $aliases[$breadcrumb_text] : $breadcrumb_text;
					}
					
				} */
				
				
				// $product['vendor_category'] = [];
				// $product['category'] = $vendor_category[ count($vendor_category) - 1 ];
				// $product['vendor_category'][] = implode('@@', $vendor_category);
				// $product['description'] = pq('.product_tab>.korpus>div:eq(0)>.detail-text')->html();
				
				$description = pq('.product_tab>.korpus>div:eq(0)>.detail-more')->prev('.detail-text');
				$description->find('p:last')->remove();
				$product['description'] = $description->html();
				
				// поиск атрибутов
				$product['props'] = [];
				
				foreach(pq('.detail-text>.tab_param>li[data-id]') as $attrs){
					$prop_val = trim(pq($attrs)->find('span')->remove()->text());
					$prop_name = trim(pq($attrs)->text());
					$product['props'][] = [$prop_name, $prop_val];
				}
				
				$product['img'] = [];
				
				$count_imgs = 0;
				foreach(pq('.thumbs_mini li>a') as $img)	{
					
					if(++$count_imgs > 10){
						break;
					}
					
					$product['img'][] = $this->site . pq($img)->attr('href');
				}
				
				if(!count($product['img']) ) {
					$this->j('нет картинок - ' . $product['link'], 0 );
					$good_doc->unloadDocument();
					continue;
				}
				// $this->j($product);
				
				$good_doc->unloadDocument();
				$goods = [];
				if(file_exists(static::CACHE_FILE)){
					$goods = unserialize(file_get_contents(static::CACHE_FILE));
				}
				// j(count($goods),0);
				$goods[] = $product;
				file_put_contents(static::CACHE_FILE, serialize($goods));
				// return;
			}
			
			// j('ищем другую страницу',0);
			$next_page = $doc->find('a.modern-page-next');
			if($next_page->length){
				$href = $this->site . $next_page->attr('href');
				$doc->unloadDocument();
				Parser::j('Следующая страница - ' . $href, 0);
				$this->get_content($href);
			}
			
			$doc->unloadDocument();
			
		}
		
	}
	
	$Parser = new XMotorsParser('x-m.su', 'https://x-m.su');
	
	$Parser->exec();
