const puppeteer = require('puppeteer');

// Получаем URL категории из аргумента командной строки
const categoryUrl = process.argv[2];
if (!categoryUrl) {
    console.error('Укажите URL категории');
    process.exit(1);
}

// Функция задержки (чтобы не перегружать сайт)
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));

(async () => {
    const browser = await puppeteer.launch({
        headless: true,                // Работаем в фоне
        args: ['--no-sandbox', '--disable-setuid-sandbox']
    });
    const page = await browser.newPage();

    // Устанавливаем User-Agent, чтобы не блокировали
    await page.setUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36');

    let allProducts = [];
    let currentPageUrl = categoryUrl;
    let hasNextPage = true;

    while (hasNextPage) {
        console.error(`Загружаем страницу: ${currentPageUrl}`);
        await page.goto(currentPageUrl, { waitUntil: 'networkidle2', timeout: 60000 });

        // Ждём появления карточек товаров (селектор .item_block)
        try {
            await page.waitForSelector('.item_block', { timeout: 15000 });
        } catch(e) {
            console.error('Товары не найдены на странице');
            break;
        }

        // Получаем ссылки на товары на текущей странице
        const productLinks = await page.$$eval('.item_block a.dark_link', links => 
            links.map(a => a.href).filter(href => href && href.trim() !== '')
        );

        console.error(`Найдено товаров на странице: ${productLinks.length}`);

        // Проходим по каждому товару
        for (let link of productLinks) {
            console.error(`Парсим товар: ${link}`);
            const productPage = await browser.newPage();
            await productPage.setUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36');
            await productPage.goto(link, { waitUntil: 'networkidle2', timeout: 60000 });

            // Извлекаем данные
            const productData = await productPage.evaluate(() => {
                // Название
                const nameElem = document.querySelector('h1');
                const name = nameElem ? nameElem.innerText.trim() : '';

                // Цена
                let price = 0;
                const priceElem = document.querySelector('.price, .product-page-price');
                if (priceElem) {
                    const priceText = priceElem.innerText.replace(/[^\d]/g, '');
                    price = parseInt(priceText) || 0;
                }

                // Артикул / модель – используем название
                const model = name;

                // Изображения
                const images = [];
                const imgLinks = document.querySelectorAll('.galery-slider__item a, .product-detail-gallery__item a');
                imgLinks.forEach(img => {
                    let src = img.getAttribute('href');
                    if (src && !src.startsWith('http')) src = window.location.origin + src;
                    if (src && !images.includes(src)) images.push(src);
                });
                // Если не нашли – пробуем img внутри слайдера
                if (images.length === 0) {
                    const imgTags = document.querySelectorAll('.galery-slider__item img, .product-detail-gallery__item img');
                    imgTags.forEach(img => {
                        let src = img.getAttribute('src') || img.getAttribute('data-src');
                        if (src && !src.startsWith('http')) src = window.location.origin + src;
                        if (src && !images.includes(src)) images.push(src);
                    });
                }

                // Описание
                const descElem = document.querySelector('.detail_text, .product-detail__description');
                const description = descElem ? descElem.innerHTML : '';

                // Краткое описание (если есть)
                const shortDescElem = document.querySelector('.preview_text');
                const short_description = shortDescElem ? shortDescElem.innerText : '';

                // Характеристики (таблица или список)
                const props = [];
                // Таблица .props_table
                const tableRows = document.querySelectorAll('.props_table tr');
                tableRows.forEach(row => {
                    const nameCell = row.querySelector('.char_name, td:first-child');
                    const valueCell = row.querySelector('.char_value, td:last-child');
                    if (nameCell && valueCell) {
                        const propName = nameCell.innerText.trim();
                        const propValue = valueCell.innerText.trim();
                        if (propName && propValue) props.push([propName, propValue]);
                    }
                });
                // Если не таблица – ищем .prop_item
                if (props.length === 0) {
                    const propItems = document.querySelectorAll('.prop_item');
                    propItems.forEach(item => {
                        const nameElem = item.querySelector('.char_name');
                        const valueElem = item.querySelector('.char_value');
                        if (nameElem && valueElem) {
                            const propName = nameElem.innerText.trim();
                            const propValue = valueElem.innerText.trim();
                            if (propName && propValue) props.push([propName, propValue]);
                        }
                    });
                }

                // Производитель (по умолчанию)
                let manufacturer = 'Тактика';
                const brandElem = document.querySelector('.brand, .manufacturer');
                if (brandElem) manufacturer = brandElem.innerText.trim();

                // Категории (хлебные крошки)
                const breadcrumbs = [];
                const breadcrumbLinks = document.querySelectorAll('.breadcrumbs a, .breadcrumb a');
                breadcrumbLinks.forEach(link => {
                    const text = link.innerText.trim();
                    if (text && text !== 'Главная' && text !== name) breadcrumbs.push(text);
                });
                const vendor_category = breadcrumbs.length ? [breadcrumbs.join('@@')] : ['Лодки и катера'];

                // Теги (например, длина)
                const tags = [];
                const lengthProp = props.find(p => p[0] === 'Длина, см');
                if (lengthProp) tags.push(lengthProp[1] + ' см');

                return {
                    name,
                    model,
                    sku: model,
                    price,
                    stock: 1,
                    vendor: 'tactic-boat.ru',
                    img: images.slice(0, 10),
                    description,
                    short_description,
                    props,
                    manufacturer,
                    vendor_category,
                    tag: tags,
                    h1: name,
                    title: `Купить ${name} в Новосибирске`,
                    link
                };
            });

            if (productData.name && productData.price && productData.img.length) {
                allProducts.push(productData);
                console.error(`  -> Собран товар: ${productData.name} (${productData.price} руб.)`);
            } else {
                console.error(`  -> Пропущен (нет цены или картинок)`);
            }

            await productPage.close();
            await delay(1000); // задержка между товарами
        }

        // Проверяем пагинацию
        const nextButton = await page.$('.module-pagination .flex-nav-next:not(.flex-disabled) a');
        if (nextButton) {
            const nextHref = await page.evaluate(btn => btn.href, nextButton);
            if (nextHref && nextHref !== currentPageUrl) {
                currentPageUrl = nextHref;
                console.error(`Переход на следующую страницу: ${currentPageUrl}`);
                await delay(1000);
                continue;
            }
        }
        hasNextPage = false;
    }

    await browser.close();

    // Выводим результат в JSON
    console.log(JSON.stringify(allProducts, null, 2));
})();