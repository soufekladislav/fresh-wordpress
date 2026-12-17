# Fresh Crackers na míru – 0.2.0-beta.3 (DEV)

Aktualizujte **Fresh Theme i Fresh Builder** ze složky download. V administraci **Nástroje → Fresh Builder** zkontrolujte seznam stránek, potvrďte zálohu a klikněte na **Aplikovat nový Fresh Crackers**. Krok je záměrný: samotná aktualizace souborů pluginu nemění obsah v databázi WordPressu. První instalaci použijte pouze na prázdném webu.

## Rozsah
- Vizuální reference: aktuální veřejná titulní stránka www.freshcrackers.cz a dodaná Elementor šablona 9200 (komiks, poster, Fresh Lab), původní logo logo-FreshCrackers.png a známé produktové ilustrace. Poppins, #9EC415, #E40058, #121212, bílá; široká světlá hlavička, výrazné růžové CTA, kontrastní sekce, mobilní menu.
- Domů: skutečná nastavená titulní stránka, zákaznické cíle, živé nabídky, postup data–strategie–realizace, Fresh Lab, projekty, magazín a kontakt. Podnikání zachovává adresu /sluzby/. Šest tematických landing pages a další hlavní obsahové stránky mají relevantní ilustrace, konkrétní doporučené produkty a CTA.
- WooCommerce zůstává jediným zdrojem produktů, cen a nákupu. Odkazy na účet využívají stávající WooCommerce stránku. Pro registraci povolte vytváření účtů na stránce Můj účet v nastavení WooCommerce.
- Všechny stránky jsou editovatelné jako nativní WP bloky. Obrázky a původní video jsou pro tuto verzi odkazovány z produkčního webu, video se nespouští automaticky. Žádné nové závislosti na Elementoru.

## Ochrana stávajících dat
- Přehled v instalátoru ukazuje přesná ID a odkazy, umožňuje vynechat jednotlivé stránky. Výslovný výběr umožňuje přestavět i ručně vytvořenou či Elementor stránku. Bez explicitního výběru se ruční obsah nepřepisuje.
- Zachování ID, slugů, účtů, objednávek, cen a nastavení. Chráněny jsou WooCommerce funkční stránky, právní stránky a nepublikované stránky. Na hostech freshcrackers.cz a www.freshcrackers.cz je aplikace P0 a první instalace blokována.
- Původní obsah, název, Elementor režim a šablona se ukládají do metadat _fb_p0_original a poslední verze do _fb_p0_previous. Standardní WP revize jsou zachovány, pokud jsou aktivní. Vybraná Elementor stránka přejde na nativní režim; její Elementor data nejsou smazána. Před instalací je rovněž nezbytná úplná záloha.
- Pokud byl stávající obsah ručně upraven, při dalším explicitním výběru se nahradí. Nevybírejte proto stránky, které chcete ponechat.

## Testování
Sestavení: scripts/build-release.py; testy: tests/check_packages.py, tests/check_p0.py, JS/PHP lint a real WordPress + WooCommerce smoke test v GitHub Actions. Po aplikaci otevřete skutečnou titulní stránku, /sluzby/, ostatní vybrané stránky na DEV, zkontrolujte mobil, živé nabídky, účet a vymažte případnou LiteSpeed cache. Odesílání kontaktu, registrace, objednávka, Fresh Advisor, Community, Benchmarks, Affiliate a další integrace patří do následné kontroly. Ostrý web v této verzi nenasazovat.
