# Fresh WordPress 0.2.0-beta.2 – P0 Business (DEV)
 
Aktualizujte Fresh Theme i Fresh Builder ze složky download. V administraci **Nástroje → Fresh Builder** potvrďte zálohu a testovací web, klikněte na **Aktualizovat obchodní stránky P0**. Při prvním importu na prázdný DEV se P0 aplikuje po vytvoření struktury automaticky. Na existujícím webu se původní data znovu neimportují.

- Obsahový balíček: plugins/fresh-builder/packages/freshcrackers/p0.json. Builder sestaví nativní Gutenberg bloky, které lze upravovat ve Stránkách. WooCommerce shortcode products používá ID skutečných produktů (zjištěných podle slugů), aktuální ceny a nativní nákup. Produkty bez WooCommerce se nezakládají, seznam se nahradí poptávkou.
- Stávající ID, slug, uživatelé, objednávky, produktové ceny a nastavení zůstávají. Stránky nespravované instalátorem, nepublikované a Elementor stránky jsou přeskočeny. Při prvním P0 se spravovaný obsah nahradí po výslovném potvrzení zálohy. Zůstane uložen původní obsah a název v metadatu _fb_p0_original a ve standardních revizích (pokud jsou povolené). Opakovaná P0 aktualizace nepřepisuje ručně upravený P0 obsah.
- Registrace: WooCommerce → Nastavení → Účty a soukromí → povolit vytvoření účtu na stránce Můj účet, dle potřeby. P0 zachovává stávající nastavení; znovu aplikujte P0 pro změnu textů odkazů. Kontaktní formulář používá stávající shortcode, nonce a wp_mail; ověřte doručení na DEV.
- Grafika dle dodaných Elementor šablon 9200, 8673, 9031, 8551 a 9268: Poppins, #9EC415, #E40058, #111111 a světlé plochy. Zachována veřejná URL obrázků a logo z beta.1. Téma obsahuje pouze univerzální prezentační CSS a nativní WooCommerce šablonu.
- Integrace Fresh Advisor, Community, Benchmarks, Affiliate, dotací a interních aplikací nejsou součástí tohoto P0. Právní stránky, detailní příběh, obchodnický shortcode a existující kalkulačka zůstávají zachovány. Obrázky jsou zatím z produkce. Ověření prohlížečem a doručování e-mailů až na DEV.

Testování: python3 tests/check_p0.py a tests/check_packages.py; node --check; GitHub Actions obsahuje PHP lint a WordPress smoke test. Před nasazením produkce je nutná kontrola skutečného webu, objednávky a registrace.
