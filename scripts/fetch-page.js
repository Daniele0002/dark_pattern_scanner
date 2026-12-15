const { chromium } = require('playwright');

async function main() {
    const url = process.argv[2];

    if (!url) {
        console.error('Devi specificare un URL.');
        process.exit(1);
    }

    const browser = await chromium.launch({
        headless: true
    });

    try {
        const page = await browser.newPage();

        await page.goto(url, {
            waitUntil: 'domcontentloaded',
            timeout: 60000
        });

        await page.waitForTimeout(5000);

        const html = await page.content();

        console.log(html);

    } finally {
        await browser.close();
    }
}

main().catch(error => {
    console.error(error.message);
    process.exit(1);
});