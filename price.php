<?php header('Content-Type: text/html; charset=utf-8'); ?>

<title><?= basename(dirname(__FILE__));?> цены</title>
<meta charset='utf-8'/>
<?php
	
	error_reporting(E_ALL & ~E_NOTICE);
	ini_set('display_errors', 1);
	
	set_time_limit(0);
	
	require './../vendor/autoload.php';
	require './../edit_price.php';
	
	const CACHE_FILE = 'price.txt';
	const SITE = 'https://redandv.ru';
	
	
	
	file_put_contents(CACHE_FILE, '');
	// поиск ссылок на категории
	$doc = phpQuery::newDocumentHtml(preg_replace('/<head.*>/U', '<head>', file_get_contents(SITE)), 'utf-8');
	// $doc = phpQuery::newDocumentHtml(file_get_contents('redan.html'));echo $doc; die;
	$cats = [];
	// j(htmlspecialchars(pq('.categories-h__item')->html()));
	foreach(pq('.categories-h__item') as $key=>$main_cat){
		// j(htmlspecialchars(pq( $main_cat)->html()));
		j($key);
		if(!in_array(trim(pq('.categories-h__title', $main_cat)->text()), ['Винты', 'Запчасти'])){
			continue;
		}
		
		$selector = 'a.subcat-h-deployed__title';
		if(pq('.subcat-h-deployed__sub a', $main_cat)->length){
			$selector = '.subcat-h-deployed__sub a';
		}
		foreach(pq($selector, $main_cat) as $sub_cat){
			$cats[] = SITE . pq($sub_cat)->attr('href');
		}
		
	}
	$doc->unloadDocument();
	j($cats);
	foreach($cats as $cat_url){
		get_content($cat_url);
	}
	
	edit_price();
	
	function get_content($cat_url){
		// j($cat_url,0);
		$html = file_get_contents($cat_url);
		
		$doc = phpQuery::newDocument(preg_replace('/<head.*>/U', '<head>', $html));
		
		foreach(pq('.product-list__item') as $item){
			// j(htmlspecialchars(pq($item))->html());
			$product = [];
			// pq('.ruble', $item)->remove();
			$product['price'] = preg_replace('/\D/', '', pq('.product-list__price .price', $item)->text());
			if(!$product['price']){
				continue;
			}
			$product_name =  trim(pq('.product-list__name', $item)->text());
			$product['name'] = $product_name;
			// j($product);
			$goods = [];
			if(file_exists(CACHE_FILE)){
				$goods = unserialize(file_get_contents(CACHE_FILE));
			}
			$goods[] = $product;
			file_put_contents(CACHE_FILE, serialize($goods));
		}
		// j('ищем другую страницу',0);
		$next_page = $doc->find('.paging-nav li:last a.inline-link');
		if($next_page->length){
			$href = SITE . $next_page->attr('href');
			$doc->unloadDocument();
			// j('Следующая страница - ' . $href, 0);
			get_content($href);
		}
		else {
			// j('Нет следущей страницы',0);
		}
		
		$doc->unloadDocument();
	}
	
	function j($m, $die = 1){
		echo '<pre>';
		print_r($m);
		echo '</pre>';
		$die && die();
		ob_flush();
		flush();
	}
	
