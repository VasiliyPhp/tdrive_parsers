<?php

require '../Parser.php';

class TacticBoatParser extends Parser {

    const GRAPHQL_URL = 'https://tactic-boat.ru/api/graphql';

    private $categoryCodes = [
        'motornye-lodki-i-katera',
        'rowing-boats',
        'kayutnye-katera',
    ];

    public function grab() {
        foreach ($this->categoryCodes as $code) {
            $this->j("Обработка категории: $code", 0);
            $this->fetchProductsByCategoryCode($code);
        }
        $this->j("Парсинг завершён", 0);
    }

    private function fetchProductsByCategoryCode($code) {
        $query = <<<GQL
        query GetProducts(\$code: String!) {
            products(
                where: {
                    category: { some: { code: { equals: \$code } } }
                    isActive: { equals: true }
                }
                orderBy: { title: asc }
            ) {
                id
                link
                title
                price
                vendorCode
                preview {
                    image { url }
                }
                image {
                    image { url }
                }
                category {
                    id
                    title
                    code
                    isActive
                }
            }
        }
GQL;

        $variables = ['code' => $code];
        $response = $this->graphqlRequest($query, $variables);
        
        if (!$response || !isset($response['data']['products'])) {
            $this->j("Ошибка API для категории $code", 0);
            return;
        }

        $products = $response['data']['products'];
        $this->j("Получено товаров из API: " . count($products), 0);

        foreach ($products as $item) {
            $productUrl = rtrim($this->site, '/') . '/' . $code . '/' . $item['link'];
            $this->j("Парсим: $productUrl", 0);
            
            $details = $this->parseProductPage($productUrl);
            
            if ($details === false) {
                $this->j("Пропущен товар: не удалось загрузить страницу", 0);
                continue;
            }
            
            $product = $this->buildProductArray($item, $details);
            
            if ($product) {
                $this->saveToCache($product);
                $this->j("Сохранён: {$product['name']} - {$product['price']} руб.", 0);
            } else {
                $this->j("Пропущен товар: {$item['title']} (не прошёл валидацию)", 0);
            }
            
            sleep(1);
        }
    }

    /**
     * Парсит цену из текста с поддержкой тысяч и десятичных
     */
    private function parsePrice($priceText) {
        $cleaned = preg_replace('/[^\d,.]/', '', $priceText);
        
        if (strpos($cleaned, ',') !== false || strpos($cleaned, '.') !== false) {
            $cleaned = str_replace('.', '', $cleaned);
            $cleaned = str_replace(',', '.', $cleaned);
            $price = (int)floor(floatval($cleaned));
        } else {
            $price = (int)$cleaned;
        }
        
        return $price;
    }

    /**
     * Парсит HTML страницу товара
     */
    private function parseProductPage($url) {
    $html = $this->getHtml($url);
    if (!$html) {
        return false;
    }
    
    if (strpos($html, '404') !== false && strpos($html, 'Not Found') !== false) {
        return false;
    }
    
    $doc = phpQuery::newDocumentHtml($html);
    $details = [];
    
    // Название
    $h1 = pq('h1')->text();
    $details['name'] = trim($h1);
    
    // Артикул
    $articleText = pq('.article, .product-article, div:contains("Артикул:")')->text();
    if (preg_match('/Артикул:\s*(\S+)/', $articleText, $matches)) {
        $details['sku'] = trim($matches[1]);
    }
    
    // ЦЕНА
    $price = 0;
    $priceText = '';
    
    $totalBlock = pq('div:contains("Итоговая стоимость:")');
    if ($totalBlock->length) {
        $totalHtml = $totalBlock->html();
        if (preg_match('/Итоговая стоимость:\s*(\d{1,3}(?:,\d{3})*)\s?₽/u', $totalHtml, $matches)) {
            $priceText = $matches[1];
            $this->j("  Итоговая стоимость: '$priceText'", 0);
        }
    }
    
    if (empty($priceText)) {
        $priceElem = pq('.product-page .product-price, .price, .current-price');
        if ($priceElem->length) {
            $elemText = $priceElem->text();
            if (preg_match('/(\d{1,3}(?:,\d{3})*)\s?₽/u', $elemText, $matches)) {
                $priceText = $matches[1];
            }
        }
    }
    
    if (empty($priceText)) {
        $body = pq('body')->html();
        if (preg_match('/(\d{1,3}(?:,\d{3})*)\s?₽/u', $body, $matches)) {
            $priceText = $matches[1];
        }
    }
    
    if (!empty($priceText)) {
        $price = (int)str_replace(',', '', $priceText);
    }
    
    $details['price'] = $price;
    $this->j("  Цена: $price", 0);
    
    // Изображения
    $images = [];
    $galleryLinks = pq('.galery-slider__item a, .product-gallery a, .swiper-slide a');
    foreach ($galleryLinks as $el) {
        $src = pq($el)->attr('href');
        if (!$src) $src = pq($el)->attr('src');
        if ($src && strpos($src, 'http') !== 0) {
            $src = $this->site . $src;
        }
        if ($src && !in_array($src, $images)) {
            $images[] = $src;
        }
    }
    if (empty($images)) {
        $imgs = pq('.product-image img, .product-gallery img, .swiper-slide img');
        foreach ($imgs as $img) {
            $src = pq($img)->attr('src') ?: pq($img)->attr('data-src');
            if ($src && strpos($src, 'http') !== 0) {
                $src = $this->site . $src;
            }
            if ($src && !in_array($src, $images)) {
                $images[] = $src;
            }
        }
    }
    $details['images'] = array_slice($images, 0, 10);
    
    // ===== ОПИСАНИЕ (без дублей) =====
    $descHtml = '';
    
    // Берём только #description > div > div
    $descBlock = pq('#description > div > div');
    if ($descBlock->length) {
        $descHtml = $descBlock->html();
    } else {
        // fallback
        $descBlock = pq('#description');
        if ($descBlock->length) {
            $descHtml = $descBlock->html();
        }
    }
    
    $details['description'] = $descHtml;
    
    // ===== БАЗОВАЯ КОМПЛЕКТАЦИЯ (из product-info-block-mobile) =====
    $baseConfigHtml = '';
    $configBlock = pq('.product-info-block-mobile');
    if ($configBlock->length) {
        // Ищем внутри блок с комплектацией
        $configInner = $configBlock->find('.config-wrap, .equipment, .komplektatsiya');
        if ($configInner->length) {
            $baseConfigHtml = $configInner->html();
        } else {
            $baseConfigHtml = $configBlock->html();
        }
    }
    
    // Если нашли комплектацию, добавляем её в описание
    if (!empty($baseConfigHtml)) {
        $details['description'] .= '<h3>Базовая комплектация</h3>' . $baseConfigHtml;
    }
    
    // ===== ХАРАКТЕРИСТИКИ =====
    $props = [];
    $paramsBlock = pq('#params_boat');
    if ($paramsBlock->length) {
        $table = $paramsBlock->find('table');
        if ($table->length) {
            $rows = $table->find('tr');
            foreach ($rows as $row) {
                $name = trim(pq($row)->find('th, td:first-child')->text());
                $value = trim(pq($row)->find('td:last-child')->text());
                if ($name && $value && $name != $value) {
                    $props[$name] = [$name, $value];
                }
            }
        } else {
            $list = $paramsBlock->find('li');
            foreach ($list as $li) {
                $text = pq($li)->text();
                if (strpos($text, ':') !== false) {
                    list($n, $v) = explode(':', $text, 2);
                    $n = trim($n);
                    $v = trim($v);
                    if ($n && $v) $props[$n] = [$n, $v];
                }
            }
        }
    }
    $details['props'] = $props;
    
    // Производитель
    $manufacturer = pq('.brand, .manufacturer, [itemprop="brand"]')->text();
    $details['manufacturer'] = trim($manufacturer) ?: 'Тактика';
    
    // ===== ТЕГИ =====
    $tags = [];
    
    // Ищем теги в разных местах
    $tagSources = [
        '.product-tags a',
        '.tags a',
        '.product-tags span',
        '.tags span',
        '.product-label',
        '.badge'
    ];
    
    foreach ($tagSources as $selector) {
        $elements = pq($selector);
        foreach ($elements as $el) {
            $tagText = trim(pq($el)->text());
            if ($tagText && !in_array($tagText, $tags)) {
                $tags[] = $tagText;
            }
        }
    }
    
    // Также ищем теги через атрибуты data-tags или rel
    $tagAttr = pq('[data-tags], [rel="tag"]');
    foreach ($tagAttr as $el) {
        $tagText = trim(pq($el)->attr('data-tags') ?: pq($el)->attr('rel'));
        if ($tagText && !in_array($tagText, $tags)) {
            $tags[] = $tagText;
        }
    }
    
    $details['tags'] = $tags;
    $this->j("  Найдено тегов: " . count($tags), 0);
    
    phpQuery::unloadDocuments();
    return $details;
}

    private function buildProductArray($apiItem, $details) {
        $name = !empty($details['name']) ? $details['name'] : trim($apiItem['title'] ?? '');
        
        // Цена: приоритет у HTML
        $price = 0;
        if (!empty($details['price']) && $details['price'] > 0 && $details['price'] < 1000000000) {
            $price = $details['price'];
        } elseif (!empty($apiItem['price']) && $apiItem['price'] > 0) {
            $price = (int)$apiItem['price'];
        }
        
        $images = !empty($details['images']) ? $details['images'] : [];
        
        if (empty($images)) {
            if (!empty($apiItem['preview']['image']['url'])) {
                $images[] = $apiItem['preview']['image']['url'];
            }
            if (!empty($apiItem['image']['image']['url'])) {
                $images[] = $apiItem['image']['image']['url'];
            }
            $images = array_unique($images);
        }
        
        // Валидация
        if (empty($name)) {
            $this->j("  Пропущен: пустое название", 0);
            return null;
        }
        
        if ($price <= 0) {
            $this->j("  Пропущен: цена = $price", 0);
            return null;
        }
        
        if (empty($images)) {
            $this->j("  Пропущен: нет изображений", 0);
            return null;
        }
        
        // Категории
        $vendorCategories = [];
        if (!empty($apiItem['category']) && is_array($apiItem['category'])) {
            foreach ($apiItem['category'] as $cat) {
                if (isset($cat['isActive']) && $cat['isActive'] === true) {
                    $vendorCategories[] = $cat['title'];
                    break;
                }
            }
            if (empty($vendorCategories) && count($apiItem['category']) > 0) {
                $vendorCategories[] = $apiItem['category'][0]['title'];
            }
        }
        if (empty($vendorCategories)) {
            $vendorCategories[] = 'Лодки и катера';
        }
        
        $sku = !empty($details['sku']) ? $details['sku'] : ($apiItem['vendorCode'] ?? $name);
        
        $props = $details['props'] ?? [];
        if (!isset($props['Артикул']) && $sku && $sku != $name) {
            $props['Артикул'] = ['Артикул', $sku];
        }
        
        return [
            'name' => $name,
            'model' => $sku,
            'sku' => $sku,
            'price' => $price,
            'stock' => 1,
            'vendor' => $this->vendor,
            'img' => $images,
            'description' => $details['description'] ?? '',
            'short_description' => $details['short_description'] ?? '',
            'props' => $props,
            'manufacturer' => $details['manufacturer'] ?? 'Тактика',
            'vendor_category' => $vendorCategories,
            'h1' => $name,
            'title' => 'Купить ' . $name . ' в Новосибирске',
            'tag' => $details['tags'] ?? [],
        ];
    }

    private function graphqlRequest($query, $variables = []) {
        $payload = json_encode([
            'query' => $query,
            'variables' => $variables,
        ]);
        
        $ch = curl_init(self::GRAPHQL_URL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json',
        ]);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $result = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            $this->j("cURL GraphQL ошибка: $error", 0);
            return null;
        }
        
        $data = json_decode($result, true);
        if (isset($data['errors'])) {
            $this->j("GraphQL ошибка: " . print_r($data['errors'], true), 0);
            return null;
        }
        
        return $data;
    }
    
    private function getHtml($url) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
        curl_setopt($ch, CURLOPT_COOKIEFILE, __DIR__ . '/cookie.txt');
        curl_setopt($ch, CURLOPT_COOKIEJAR, __DIR__ . '/cookie.txt');
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        $html = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode >= 400) {
            $this->j("  HTTP ошибка $httpCode для $url", 0);
            return false;
        }
        
        return $html;
    }
    
    private function saveToCache($product) {
        $goods = [];
        if (file_exists(static::CACHE_FILE)) {
            $goods = unserialize(file_get_contents(static::CACHE_FILE));
        }
        $goods[] = $product;
        file_put_contents(static::CACHE_FILE, serialize($goods));
    }
}

$Parser = new TacticBoatParser('tactic-boat.ru', 'https://tactic-boat.ru');
$Parser->exec();