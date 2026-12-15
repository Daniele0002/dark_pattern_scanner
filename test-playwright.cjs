
const { chromium } = require('playwright');

(async () => {
    const browser = await chromium.launch({
        headless: true
    });

    const page = await browser.newPage();

    try {
        const response = await page.goto(
            'https://www.mattressfirm.com/copper-10-medium-hybrid-mattress/5637671078.p?variantid=5637671103',
            {
                waitUntil: 'domcontentloaded',
                timeout: 60000
            }
        );

        console.log('Status HTTP:', response?.status());
        console.log('Titolo:', await page.title());

        const html = await page.content();

        console.log('HTML ricevuto:', html.length, 'caratteri');

        require('fs').writeFileSync(
            'pagina-test.html',
            html,
            'utf8'
        );

        console.log('HTML salvato in pagina-test.html');

    } catch (error) {
        console.error('Errore:', error.message);
    } finally {
        await browser.close();
    }
})();
