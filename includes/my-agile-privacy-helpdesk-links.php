<?php

if( !defined( 'MAP_PLUGIN_NAME' ) )
{
	exit('Not allowed.');
}

/**
 * Single source of truth for every helpdesk URL rendered in wp-admin.
 */
final class MAP_Helpdesk_Links
{
	/**
	 * Full map: key => array( language => URL ), languages it, en, fr, de, es, pt-br.
	 *
	 * @return array
	 */
	private static function get_map()
	{
		// Every language is served under its own prefix.
		$it    = 'https://www.myagileprivacy.com/it/';
		$en    = 'https://www.myagileprivacy.com/en/';
		$fr    = 'https://www.myagileprivacy.com/fr/';
		$de    = 'https://www.myagileprivacy.com/de/';
		$es    = 'https://www.myagileprivacy.com/es/';
		$pt_br = 'https://www.myagileprivacy.com/pt-br/';

		return array(
			'install' => array(
				'it' => $it . 'helpdesk/come-installare-myagileprivacy-sul-tuo-sito-web/',
				'en' => $en . 'helpdesk/how-to-install-myagileprivacy-on-your-website/',
				'fr' => $fr . 'helpdesk/installer-my-agile-privacy-sur-votre-site/',
				'de' => $de . 'helpdesk/my-agile-privacy-installieren/',
				'es' => $es . 'helpdesk/instalar-my-agile-privacy/',
				'pt-br' => $pt_br . 'helpdesk/instalar-my-agile-privacy-no-site/',
			),
			'options_guide' => array(
				'it' => $it . 'helpdesk/guida-alle-opzioni-di-my-agile-privacy/',
				'en' => $en . 'helpdesk/my-agile-privacy-options-guide/',
				'fr' => $fr . 'helpdesk/guide-options-my-agile-privacy/',
				'de' => $de . 'helpdesk/anleitung-optionen-my-agile-privacy/',
				'es' => $es . 'helpdesk/guia-de-opciones-my-agile-privacy/',
				'pt-br' => $pt_br . 'helpdesk/guia-de-opcoes-my-agile-privacy/',
			),
			'customize_banner' => array(
				'it' => $it . 'helpdesk/come-personalizzare-il-cookie-banner-di-my-agile-privacy/',
				'en' => $en . 'helpdesk/how-to-customise-the-my-agile-privacy-cookie-banner/',
				'fr' => $fr . 'helpdesk/personnaliser-banniere-de-cookies-my-agile-privacy/',
				'de' => $de . 'helpdesk/cookie-banner-von-my-agile-privacy-anpassen/',
				'es' => $es . 'helpdesk/personalizar-banner-de-cookies-my-agile-privacy/',
				'pt-br' => $pt_br . 'helpdesk/personalizar-o-banner-de-cookies-my-agile-privacy/',
			),
			'ab_test' => array(
				'it' => $it . 'helpdesk/test-ab-del-banner/',
				'en' => $en . 'helpdesk/banner-ab-test/',
				'fr' => $fr . 'helpdesk/test-ab-banniere-cookies/',
				'de' => $de . 'helpdesk/ab-test-cookie-banner/',
				'es' => $es . 'helpdesk/prueba-ab-banner-de-cookies/',
				'pt-br' => $pt_br . 'helpdesk/teste-ab-banner-de-cookies/',
			),
			'consent_stats' => array(
				'it' => $it . 'helpdesk/come-usare-le-statistiche-di-consenso/',
				'en' => $en . 'helpdesk/how-to-use-consent-statistics/',
				'fr' => $fr . 'helpdesk/utiliser-statistiques-de-consentement/',
				'de' => $de . 'helpdesk/einwilligungsstatistiken-nutzen/',
				'es' => $es . 'helpdesk/usar-estadisticas-de-consentimiento/',
				'pt-br' => $pt_br . 'helpdesk/como-usar-estatisticas-de-consentimento/',
			),
			'geolocation' => array(
				'it' => $it . 'helpdesk/come-attivare-la-geolocalizzazione/',
				'en' => $en . 'helpdesk/how-to-enable-geolocation/',
				'fr' => $fr . 'helpdesk/activer-la-geolocalisation/',
				'de' => $de . 'helpdesk/geolokalisierung-aktivieren/',
				'es' => $es . 'helpdesk/como-activar-la-geolocalizacion/',
				'pt-br' => $pt_br . 'helpdesk/como-ativar-a-geolocalizacao/',
			),
			'js_events' => array(
				'it' => $it . 'helpdesk/eventi-javascript-del-consenso-guida-per-sviluppatori/',
				'en' => $en . 'helpdesk/javascript-consent-events-a-developers-guide/',
				'fr' => $fr . 'helpdesk/evenements-javascript-consentement-guide-equipes-developpement/',
				'de' => $de . 'helpdesk/javascript-einwilligungsereignisse-leitfaden/',
				'es' => $es . 'helpdesk/eventos-de-consentimiento-javascript-guia/',
				'pt-br' => $pt_br . 'helpdesk/eventos-de-consentimento-javascript-guia/',
			),
			'post_install_faq' => array(
				'it' => $it . 'helpdesk/domande-frequenti-post-installazione/',
				'en' => $en . 'helpdesk/post-installation-frequently-asked-questions/',
				'fr' => $fr . 'helpdesk/questions-frequentes-apres-installation/',
				'de' => $de . 'helpdesk/haeufige-fragen-nach-der-installation/',
				'es' => $es . 'helpdesk/preguntas-frecuentes-tras-la-instalacion/',
				'pt-br' => $pt_br . 'helpdesk/perguntas-frequentes-apos-a-instalacao/',
			),
			'private_area_guide' => array(
				'it' => $it . 'helpdesk/guida-allutilizzo-dellarea-privata/',
				'en' => $en . 'helpdesk/guide-to-using-the-customer-area/',
				'fr' => $fr . 'helpdesk/guide-utilisation-espace-client/',
				'de' => $de . 'helpdesk/kundenbereich-nutzen/',
				'es' => $es . 'helpdesk/guia-area-de-cliente/',
				'pt-br' => $pt_br . 'helpdesk/guia-area-do-cliente/',
			),
			// The private area web application itself (not a guide): Italian and English domains only.
			'private_area_app' => array(
				'it' => 'https://areaprivata.myagileprivacy.com/',
				'en' => 'https://privatearea.myagileprivacy.com/',
			),
			'cookie_shield' => array(
				'it' => $it . 'helpdesk/come-rilevare-e-bloccare-i-cookie-automaticamente-con-il-cookie-shield/',
				'en' => $en . 'helpdesk/how-to-automatically-detect-and-block-cookies-with-cookie-shield/',
				'fr' => $fr . 'helpdesk/detecter-bloquer-cookies-automatiquement-cookie-shield/',
				'de' => $de . 'helpdesk/cookies-automatisch-erkennen-blockieren-cookie-shield/',
				'es' => $es . 'helpdesk/detectar-y-bloquear-cookies-con-cookie-shield/',
				'pt-br' => $pt_br . 'helpdesk/detectar-e-bloquear-cookies-com-cookie-shield/',
			),
			'contact_forms' => array(
				'it' => $it . 'helpdesk/come-mettere-a-norma-gdpr-i-moduli-di-contatto/',
				'en' => $en . 'helpdesk/how-to-make-contact-forms-gdpr-compliant/',
				'fr' => $fr . 'helpdesk/formulaires-de-contact-conformes-rgpd/',
				'de' => $de . 'helpdesk/dsgvo-kontaktformulare-umsetzen/',
				'es' => $es . 'helpdesk/adaptar-rgpd-formularios-de-contacto/',
				'pt-br' => $pt_br . 'helpdesk/formularios-de-contato-em-conformidade-gdpr/',
			),
			// The Cookie list and the Cookie edit screens.
			'cookie_management' => array(
				'it' => $it . 'helpdesk/come-gestire-i-cookie-di-my-agile-privacy/',
				'en' => $en . 'helpdesk/how-to-manage-my-agile-privacy-cookies/',
				'fr' => $fr . 'helpdesk/gerer-cookies-my-agile-privacy/',
				'de' => $de . 'helpdesk/cookies-in-my-agile-privacy-verwalten/',
				'es' => $es . 'helpdesk/gestionar-cookies-my-agile-privacy/',
				'pt-br' => $pt_br . 'helpdesk/gerenciar-cookies-my-agile-privacy/',
			),
			'policy_assistant' => array(
				'it' => $it . 'helpdesk/guida-personalizzazione-policy-gdpr-lpd-ccpa-pipeda-lgpd-my-agile-privacy/',
				'en' => $en . 'helpdesk/guide-to-using-the-my-agile-privacy-policy-assistant/',
				'fr' => $fr . 'helpdesk/guide-assistant-configuration-politiques-my-agile-privacy/',
				'de' => $de . 'helpdesk/anleitung-richtlinien-assistent/',
				'es' => $es . 'helpdesk/guia-asistente-de-politicas/',
				'pt-br' => $pt_br . 'helpdesk/guia-assistente-de-politicas/',
			),
			// Rendered only in the languages listed here, see has_language().
			'policy_assistant_us_laws' => array(
				'it' => $it . 'helpdesk/assistente-policy-leggi-statali-usa/',
				'en' => $en . 'helpdesk/policy-assistant-us-state-privacy-laws/',
				'fr' => $fr . 'helpdesk/assistant-politiques-lois-etats-unis/',
				'de' => $de . 'helpdesk/datenschutzgesetze-us-bundesstaaten-einrichten/',
				'es' => $es . 'helpdesk/asistente-de-politicas-leyes-estatales-estados-unidos/',
				'pt-br' => $pt_br . 'helpdesk/assistente-de-politicas-leis-estaduais-eua/',
			),
			// The Policy list and the Policy edit screens.
			'policy_management' => array(
				'it' => $it . 'helpdesk/come-gestire-le-policy-di-my-agile-privacy/',
				'en' => $en . 'helpdesk/how-to-manage-my-agile-privacy-policies/',
				'fr' => $fr . 'helpdesk/gerer-politiques-my-agile-privacy/',
				'de' => $de . 'helpdesk/richtlinien-verwalten/',
				'es' => $es . 'helpdesk/gestionar-politicas-my-agile-privacy/',
				'pt-br' => $pt_br . 'helpdesk/gerenciar-politicas-my-agile-privacy/',
			),
			'multilanguage' => array(
				'it' => $it . 'helpdesk/come-configurare-my-agile-privacy-per-siti-web-multi-lingue/',
				'en' => $en . 'helpdesk/how-to-configure-my-agile-privacy-for-multi-language-websites/',
				'fr' => $fr . 'helpdesk/configurer-my-agile-privacy-site-multilingue/',
				'de' => $de . 'helpdesk/my-agile-privacy-fuer-mehrsprachige-websites-konfigurieren/',
				'es' => $es . 'helpdesk/configurar-my-agile-privacy-sitios-multilingues/',
				'pt-br' => $pt_br . 'helpdesk/configurar-my-agile-privacy-sites-multilingues/',
			),
			'cache_wprocket' => array(
				'it' => $it . 'helpdesk/come-configurare-wp-rocket-con-my-agile-privacy/',
				'en' => $en . 'helpdesk/how-to-configure-wp-rocket-with-my-agile-privacy/',
				'fr' => $fr . 'helpdesk/configurer-wp-rocket-avec-my-agile-privacy/',
				'de' => $de . 'helpdesk/wp-rocket-mit-my-agile-privacy-konfigurieren/',
				'es' => $es . 'helpdesk/configurar-wp-rocket-con-my-agile-privacy/',
				'pt-br' => $pt_br . 'helpdesk/configurar-wp-rocket-com-my-agile-privacy/',
			),
			'cache_siteground' => array(
				'it' => $it . 'helpdesk/come-configurare-siteground-optimizer-con-my-agile-privacy/',
				'en' => $en . 'helpdesk/how-to-configure-siteground-optimizer-with-my-agile-privacy/',
				'fr' => $fr . 'helpdesk/configurer-siteground-optimizer-avec-my-agile-privacy/',
				'de' => $de . 'helpdesk/siteground-optimizer-mit-my-agile-privacy-konfigurieren/',
				'es' => $es . 'helpdesk/configurar-siteground-optimizer-con-my-agile-privacy/',
				'pt-br' => $pt_br . 'helpdesk/configurar-siteground-optimizer-com-my-agile-privacy/',
			),
			'cache_optimizepress' => array(
				'it' => $it . 'helpdesk/come-configurare-optimize-press-con-my-agile-privacy/',
				'en' => $en . 'helpdesk/how-to-configure-optimize-press-with-my-agile-privacy/',
				'fr' => $fr . 'helpdesk/configurer-optimizepress-avec-my-agile-privacy/',
				'de' => $de . 'helpdesk/optimizepress-mit-my-agile-privacy-konfigurieren/',
				'es' => $es . 'helpdesk/configurar-optimizepress-con-my-agile-privacy/',
				'pt-br' => $pt_br . 'helpdesk/configurar-optimizepress-com-my-agile-privacy/',
			),
			'cache_w3tc' => array(
				'it' => $it . 'helpdesk/come-configurare-w3-total-cache-con-my-agile-privacy/',
				'en' => $en . 'helpdesk/how-to-configure-w3-total-cache-with-my-agile-privacy/',
				'fr' => $fr . 'helpdesk/configurer-w3-total-cache-avec-my-agile-privacy/',
				'de' => $de . 'helpdesk/w3-total-cache-mit-my-agile-privacy-konfigurieren/',
				'es' => $es . 'helpdesk/configurar-w3-total-cache-con-my-agile-privacy/',
				'pt-br' => $pt_br . 'helpdesk/configurar-w3-total-cache-com-my-agile-privacy/',
			),
			'cache_speedycache' => array(
				'it' => $it . 'helpdesk/come-configurare-speedy-cache-con-my-agile-privacy/',
				'en' => $en . 'helpdesk/how-to-configure-speedy-cache-with-my-agile-privacy/',
				'fr' => $fr . 'helpdesk/configurer-speedy-cache-avec-my-agile-privacy/',
				'de' => $de . 'helpdesk/speedy-cache-mit-my-agile-privacy-konfigurieren/',
				'es' => $es . 'helpdesk/configurar-speedy-cache-con-my-agile-privacy/',
				'pt-br' => $pt_br . 'helpdesk/configurar-speedy-cache-com-my-agile-privacy/',
			),
			'cache_litespeed' => array(
				'it' => $it . 'helpdesk/come-configurare-litespeed-cache-con-my-agile-privacy/',
				'en' => $en . 'helpdesk/how-to-configure-litespeed-cache-with-my-agile-privacy/',
				'fr' => $fr . 'helpdesk/configurer-litespeed-cache-avec-my-agile-privacy/',
				'de' => $de . 'helpdesk/litespeed-cache-mit-my-agile-privacy-konfigurieren/',
				'es' => $es . 'helpdesk/configurar-litespeed-cache-con-my-agile-privacy/',
				'pt-br' => $pt_br . 'helpdesk/configurar-litespeed-cache-com-my-agile-privacy/',
			),
			'cache_generic' => array(
				'it' => $it . 'helpdesk/utilizzi-un-altro-plugin-di-cache/',
				'en' => $en . 'helpdesk/do-you-use-another-cache-plugin/',
				'fr' => $fr . 'helpdesk/autre-extension-de-cache/',
				'de' => $de . 'helpdesk/anderes-caching-plugin/',
				'es' => $es . 'helpdesk/otro-plugin-de-cache/',
				'pt-br' => $pt_br . 'helpdesk/outro-plugin-de-cache/',
			),
			'consent_mode_v2' => array(
				'it' => $it . 'supporto-alla-consent-mode-v2-cose-e-come-implementarla-a-norma-gdpr-con-my-agile-privacy/',
				'en' => $en . 'supporting-consent-mode-v2-what-it-is-and-how-to-implement-it-gdpr-compliant-with-my-agile-privacy/',
				'fr' => $fr . 'prise-en-charge-mode-consentement-v2-my-agile-privacy/',
				'de' => $de . 'consent-mode-v2-unterstuetzung-my-agile-privacy/',
				'es' => $es . 'compatibilidad-consent-mode-v2-my-agile-privacy/',
				'pt-br' => $pt_br . 'suporte-ao-consent-mode-v2-my-agile-privacy/',
			),
			'microsoft_cmode' => array(
				'it' => $it . 'come-implementare-microsoft-consent-mode-con-my-agile-privacy/',
				'en' => $en . 'how-to-implement-microsoft-consent-mode-with-my-agile-privacy/',
				'fr' => $fr . 'mode-consentement-microsoft-uet-avec-my-agile-privacy/',
				'de' => $de . 'microsoft-consent-mode-uet-my-agile-privacy/',
				'es' => $es . 'consent-mode-microsoft-uet-con-my-agile-privacy/',
				'pt-br' => $pt_br . 'consent-mode-microsoft-uet-com-my-agile-privacy/',
			),
			'clarity_cmode' => array(
				'it' => $it . 'come-implementare-clarity-consent-mode-con-my-agile-privacy/',
				'en' => $en . 'how-to-implement-clarity-consent-mode-with-my-agile-privacy/',
				'fr' => $fr . 'clarity-consent-mode-prise-en-charge-my-agile-privacy/',
				'de' => $de . 'clarity-consent-mode-mit-my-agile-privacy-umsetzen/',
				'es' => $es . 'clarity-consent-mode-en-my-agile-privacy/',
				'pt-br' => $pt_br . 'clarity-consent-mode-no-my-agile-privacy/',
			),
			'gtg' => array(
				'it' => $it . 'helpdesk/google-tag-gateway-e-consenso-cosa-cambia-per-i-tuoi-tag-e-cosa-fare/',
				'en' => $en . 'helpdesk/google-tag-gateway-and-consent-what-changes-for-your-tags-and-what-you-should-do/',
				'fr' => $fr . 'helpdesk/google-tag-gateway-et-consentement/',
				'de' => $de . 'helpdesk/google-tag-gateway-einwilligung/',
				'es' => $es . 'helpdesk/google-tag-gateway-consentimiento/',
				'pt-br' => $pt_br . 'helpdesk/google-tag-gateway-e-consentimento/',
			),
			// Standalone page, intentionally outside /helpdesk/.
			'third_party_cookies' => array(
				'it' => $it . 'guida-installazione-cookie-software-di-terze-parti/',
				'en' => $en . 'cookie-installation-guide-third-party-software/',
				'fr' => $fr . 'guide-installation-cookies-logiciels-tiers/',
				'de' => $de . 'installationsanleitung-cookies-software-drittanbieter/',
				'es' => $es . 'guia-instalacion-cookies-software-terceros/',
				'pt-br' => $pt_br . 'guia-instalacao-cookies-software-terceiros/',
			),
			'iab' => array(
				'it' => $it . 'helpdesk/come-attivare-lo-iab-tcf-con-my-agile-privacy/',
				'en' => $en . 'helpdesk/how-to-activate-the-iab-tcf-with-my-agile-privacy/',
				'fr' => $fr . 'helpdesk/activer-iab-tcf-avec-my-agile-privacy/',
				'de' => $de . 'helpdesk/iab-tcf-mit-my-agile-privacy-aktivieren/',
				'es' => $es . 'helpdesk/activar-iab-tcf-con-my-agile-privacy/',
				'pt-br' => $pt_br . 'helpdesk/ativar-iab-tcf-com-my-agile-privacy/',
			),
			'backup_restore' => array(
				'it' => $it . 'helpdesk/come-fare-backup-e-ripristino-dei-cookie/',
				'en' => $en . 'helpdesk/how-to-backup-and-restore-your-cookies/',
				'fr' => $fr . 'helpdesk/sauvegarde-restauration-cookies/',
				'de' => $de . 'helpdesk/cookie-konfiguration-sichern-und-wiederherstellen/',
				'es' => $es . 'helpdesk/copia-de-seguridad-y-restauracion-de-cookies/',
				'pt-br' => $pt_br . 'helpdesk/backup-e-restauracao-da-configuracao-de-cookies/',
			),
			'helpdesk_index' => array(
				'it' => $it . 'helpdesk/',
				'en' => $en . 'helpdesk/',
				'fr' => $fr . 'helpdesk/',
				'de' => $de . 'helpdesk/',
				'es' => $es . 'helpdesk/',
				'pt-br' => $pt_br . 'helpdesk/',
			),
			'contact' => array(
				'it' => $it . 'contattaci/',
				'en' => $en . 'contact-us/',
				'fr' => $fr . 'nous-contacter/',
				'de' => $de . 'kontakt/',
				'es' => $es . 'contacta-con-nosotros/',
				'pt-br' => $pt_br . 'fale-conosco/',
			),
			'changelog' => array(
				'it' => $it . 'changelog/',
				'en' => $en . 'changelog/',
				'fr' => $fr . 'journal-des-modifications/',
				'de' => $de . 'aenderungsprotokoll/',
				'es' => $es . 'registro-de-cambios/',
				'pt-br' => $pt_br . 'registro-de-alteracoes/',
			),
			'technical_sheet' => array(
				'it' => $it . 'scheda-e-informazioni-tecniche-myagileprivacy/',
				'en' => $en . 'technical-sheet/',
				'fr' => $fr . 'fiche-technique/',
				'de' => $de . 'technisches-datenblatt/',
				'es' => $es . 'ficha-tecnica/',
				'pt-br' => $pt_br . 'ficha-tecnica/',
			),
			// Policy Assistant step 2: one Normative card per regulation.
			'regulation_gdpr_like' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-gdpr/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-gdpr/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-rgpd/',
				'de' => $de . 'datenschutzvorschriften/dsgvo-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-el-rgpd/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-o-gdpr/',
			),
			'regulation_gdpr_gb' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-uk-gdpr/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-uk-gdpr/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-uk-gdpr/',
				'de' => $de . 'datenschutzvorschriften/uk-gdpr-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-el-uk-gdpr/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-o-uk-gdpr/',
			),
			'regulation_apdpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-l-apdpa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-apdpa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-a-l-apdpa/',
				'de' => $de . 'datenschutzvorschriften/apdpa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-apdpa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-apdpa/',
			),
			'regulation_ccpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-ccpa-cpra/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-ccpa-cpra/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-ccpa-cpra/',
				'de' => $de . 'datenschutzvorschriften/ccpa-cpra-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-ccpa-cpra/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-ccpa-cpra/',
			),
			'regulation_cpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-cpa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-cpa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-cpa/',
				'de' => $de . 'datenschutzvorschriften/cpa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-cpa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-cpa/',
			),
			'regulation_ctdpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-ctdpa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-ctdpa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-ctdpa/',
				'de' => $de . 'datenschutzvorschriften/ctdpa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-ctdpa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-ctdpa/',
			),
			'regulation_dpdpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-dpdpa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-dpdpa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-dpdpa/',
				'de' => $de . 'datenschutzvorschriften/dpdpa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-dpdpa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-dpdpa/',
			),
			'regulation_fdbr' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-fdbr/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-fdbr/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-fdbr/',
				'de' => $de . 'datenschutzvorschriften/fdbr-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-fdbr/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-fdbr/',
			),
			'regulation_incdpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-incdpa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-incdpa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-a-l-incdpa/',
				'de' => $de . 'datenschutzvorschriften/incdpa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-incdpa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-incdpa/',
			),
			'regulation_icdpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-icdpa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-icdpa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-a-l-icdpa/',
				'de' => $de . 'datenschutzvorschriften/icdpa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-icdpa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-icdpa/',
			),
			'regulation_kcdpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-kcdpa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-kcdpa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-kcdpa/',
				'de' => $de . 'datenschutzvorschriften/kcdpa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-kcdpa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-kcdpa/',
			),
			'regulation_ldpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-ldpa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-ldpa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-ldpa/',
				'de' => $de . 'datenschutzvorschriften/ldpa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-ldpa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-ldpa/',
			),
			'regulation_modpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-modpa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-modpa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-modpa/',
				'de' => $de . 'datenschutzvorschriften/modpa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-modpa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-modpa/',
			),
			'regulation_mcdpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-mcdpa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-mcdpa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-mcdpa/',
				'de' => $de . 'datenschutzvorschriften/mcdpa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-mcdpa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-mcdpa/',
			),
			'regulation_mtcdpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-mtcdpa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-mtcdpa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-mtcdpa/',
				'de' => $de . 'datenschutzvorschriften/mtcdpa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-mtcdpa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-mtcdpa/',
			),
			'regulation_ndpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-ndpa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-ndpa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-ndpa/',
				'de' => $de . 'datenschutzvorschriften/ndpa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-ndpa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-ndpa/',
			),
			'regulation_nevada' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-la-nrs-603a/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-nrs-603a/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-nrs-603a/',
				'de' => $de . 'datenschutzvorschriften/nrs-603a-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-nrs-603a/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-nrs-603a/',
			),
			'regulation_nhpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-nhpa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-nhpa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-nhpa/',
				'de' => $de . 'datenschutzvorschriften/nhpa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-nhpa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-nhpa/',
			),
			'regulation_njdpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-njdpa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-njdpa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-njdpa/',
				'de' => $de . 'datenschutzvorschriften/njdpa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-njdpa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-njdpa/',
			),
			'regulation_okcdpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-la-sb-546/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-sb-546/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-sb-546/',
				'de' => $de . 'datenschutzvorschriften/sb-546-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-sb-546/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-sb-546/',
			),
			'regulation_ocpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-ocpa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-ocpa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-a-l-ocpa/',
				'de' => $de . 'datenschutzvorschriften/ocpa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-ocpa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-ocpa/',
			),
			'regulation_ridtppa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-ridtppa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-ridtppa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-ridtppa/',
				'de' => $de . 'datenschutzvorschriften/ridtppa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-ridtppa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-ridtppa/',
			),
			'regulation_tipa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-tipa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-tipa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-tipa/',
				'de' => $de . 'datenschutzvorschriften/tipa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-tipa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-tipa/',
			),
			'regulation_tdpsa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-tdpsa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-tdpsa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-tdpsa/',
				'de' => $de . 'datenschutzvorschriften/tdpsa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-tdpsa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-tdpsa/',
			),
			'regulation_ucpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-ucpa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-ucpa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-a-l-ucpa/',
				'de' => $de . 'datenschutzvorschriften/ucpa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-ucpa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-ucpa/',
			),
			'regulation_vcdpa' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-vcdpa/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-vcdpa/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-au-vcdpa/',
				'de' => $de . 'datenschutzvorschriften/vcdpa-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-vcdpa/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-vcdpa/',
			),
			'regulation_lpd' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-la-nlpd/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-nfadp/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-a-la-lpd/',
				'de' => $de . 'datenschutzvorschriften/dsg-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-nlpd/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-nlpd/',
			),
			'regulation_pipeda' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-il-pipeda/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-pipeda/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-a-la-lprpde/',
				'de' => $de . 'datenschutzvorschriften/pipeda-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-pipeda/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-pipeda/',
			),
			'regulation_lgpd' => array(
				'it' => $it . 'normative-privacy/come-essere-a-norma-con-la-lgpd/',
				'en' => $en . 'privacy-regulations/how-to-comply-with-lgpd/',
				'fr' => $fr . 'reglementations-protection-des-donnees/se-conformer-a-la-lgpd/',
				'de' => $de . 'datenschutzvorschriften/lgpd-einhalten/',
				'es' => $es . 'normativas-proteccion-de-datos/como-cumplir-la-lgpd/',
				'pt-br' => $pt_br . 'regulamentacoes-privacidade/como-cumprir-a-lgpd/',
			),
		);
	}

	/**
	 * Resolves the current admin locale to a map language key.
	 *
	 * @return string 'it', 'en', 'fr', 'de', 'es' or 'pt-br'
	 */
	public static function get_site_language_key()
	{
		$locale = method_exists( 'MyAgilePrivacy', 'get_locale' ) ? MyAgilePrivacy::get_locale() : ( function_exists( 'get_locale' ) ? get_locale() : 'en_US' );

		return MyAgilePrivacy::get_site_language( $locale );
	}

	/**
	 * Current admin language, Italian or English.
	 *
	 * @return string 'it' or 'en'
	 */
	public static function get_language_key()
	{
		return ( 'it' === self::get_site_language_key() ) ? 'it' : 'en';
	}

	/**
	 * Whether the key has its own URL in the current admin language, without the English fallback of get().
	 *
	 * @param string $key Stable identifier, e.g. 'policy_assistant_us_laws'.
	 * @return bool
	 */
	public static function has_language( $key )
	{
		$map = self::get_map();
		$lang = self::get_site_language_key();

		return isset( $map[ $key ][ $lang ] );
	}

	/**
	 * Returns the localized URL for the given key; the anchor is a string or an array keyed by language.
	 *
	 * @param string            $key    Stable identifier, e.g. 'cookie_shield'.
	 * @param string|array|null $anchor Optional fragment, without the '#'.
	 * @return string
	 */
	public static function get( $key, $anchor = null )
	{
		$map = self::get_map();
		$lang = self::get_site_language_key();

		if( isset( $map[ $key ] ) && !isset( $map[ $key ][ $lang ] ) )
		{
			$lang = 'en';
		}

		if( isset( $map[ $key ] ) && isset( $map[ $key ][ $lang ] ) )
		{
			$url = $map[ $key ][ $lang ];
		}
		else
		{
			// unknown key: the helpdesk index, logged in development
			if( defined( 'MAP_DEV_MODE' ) && MAP_DEV_MODE )
			{
				MyAgilePrivacy::write_log( 'MAP_Helpdesk_Links: unknown key "' . $key . '", falling back to helpdesk index.' );
			}

			$url = $map['helpdesk_index'][ $lang ];
			$anchor = null;
		}

		// placeholder entries ('#') stay bare
		if( 0 !== strpos( $url, 'http' ) )
		{
			return apply_filters( 'map_helpdesk_url', $url, $key, $lang );
		}

		// UTM parameters, except on the private area
		if( 'private_area_app' !== $key && function_exists( 'add_query_arg' ) )
		{
			$utm_args = apply_filters( 'map_helpdesk_utm_args', array(
				'utm_source'  => 'myagileprivacy-plugin',
				'utm_medium'  => 'online-help',
				'utm_content' => $key,
			), $key, $lang );

			if( is_array( $utm_args ) && count( $utm_args ) > 0 )
			{
				$url = add_query_arg( $utm_args, $url );
			}
		}

		if( null !== $anchor )
		{
			$fragment = '';

			if( is_array( $anchor ) )
			{
				if( isset( $anchor[ $lang ] ) && is_string( $anchor[ $lang ] ) )
				{
					$fragment = $anchor[ $lang ];
				}
			}
			elseif( is_string( $anchor ) )
			{
				$fragment = $anchor;
			}

			if( '' !== $fragment )
			{
				$url .= '#' . ltrim( $fragment, '#' );
			}
		}

		return apply_filters( 'map_helpdesk_url', $url, $key, $lang );
	}
}

if( !function_exists( 'map_render_help_fox' ) )
{
	/**
	 * Renders the "help fox" linking to the online guide; the box needs position:relative.
	 *
	 * @param string            $key    Key known to MAP_Helpdesk_Links::get().
	 * @param string|array|null $anchor Optional page fragment.
	 * @param bool              $echo   Echo the markup (default) or return it.
	 * @return string The component HTML.
	 */
	function map_render_help_fox( $key, $anchor = null, $echo = true )
	{
		static $script_done = false;

		$url = MAP_Helpdesk_Links::get( $key, $anchor );
		$img = plugins_url( 'admin/img/fox-profile.png', MAP_PLUGIN_FILENAME );
		$greeting = __( 'Hey, I\'m "Agile" and I\'m here to help you!', 'MAP_txt' );
		$hint     = __( 'If you want to know more about these features, just click on me.', 'MAP_txt' );
		$label    = $greeting . ' ' . $hint;

		// placeholder guides resolve to '#'
		$is_external = ( 0 === strpos( $url, 'http' ) );

		$html = '<a href="' . esc_url( $url ) . '" class="map-help-fox"' . ( $is_external ? ' target="_blank" rel="noopener"' : '' ) . ' aria-label="' . esc_attr( $label ) . '">'
			. '<span class="map-help-fox-bubble">' . esc_html( $greeting ) . '<br>' . esc_html( $hint ) . '</span>'
			. '<img class="map-help-fox-img" src="' . esc_url( $img ) . '" alt="">'
			. '</a>';

		if( !$script_done )
		{
			$script_done = true;

			$html .= '<script>'
				. '(function(){'
				. 'function mapFoxInit(){'
				. 'var items = document.querySelectorAll( ".map-help-fox" );'
				. 'if( !( "IntersectionObserver" in window ) ){ for( var i = 0; i < items.length; i++ ){ items[ i ].classList.add( "is-seen" ); } return; }'
				. 'var io = new IntersectionObserver( function( entries ){'
				. 'for( var k = 0; k < entries.length; k++ ){ if( entries[ k ].isIntersecting ){ entries[ k ].target.classList.add( "is-seen" ); io.unobserve( entries[ k ].target ); } }'
				. '}, { threshold: 0.4 } );'
				. 'for( var j = 0; j < items.length; j++ ){ io.observe( items[ j ] ); }'
				. '}'
				. 'if( document.readyState === "loading" ){ document.addEventListener( "DOMContentLoaded", mapFoxInit ); } else { mapFoxInit(); }'
				. '})();'
				. '</script>';
		}

		if( $echo )
		{
			echo $html;
		}

		return $html;
	}
}

if( !function_exists( 'map_render_helpdesk_link' ) )
{
	/**
	 * Renders (or returns) an anchor pointing to a helpdesk resource.
	 *
	 * @param string            $key        Key known to MAP_Helpdesk_Links::get().
	 * @param string|null       $label_html Optional label (may contain safe HTML).
	 *                                      Defaults to the "Online Help" label.
	 * @param bool              $echo       Echo the anchor (default) or return it.
	 * @param string|array|null $anchor     Optional page fragment - see MAP_Helpdesk_Links::get().
	 * @return string The anchor HTML.
	 */
	function map_render_helpdesk_link( $key, $label_html = null, $echo = true, $anchor = null )
	{
		$url = MAP_Helpdesk_Links::get( $key, $anchor );

		if( null === $label_html )
		{
			$label_html = esc_html__( 'Online Help', 'MAP_txt' );
		}
		else
		{
			$label_html = wp_kses_post( $label_html );
		}

		// placeholder targets ('#') open in the same page
		$is_external = ( 0 === strpos( $url, 'http' ) );

		$html = '<a href="' . esc_url( $url ) . '" class="map-help-link"'
			. ( $is_external ? ' target="_blank" rel="noopener"' : '' ) . '>'
			. '<i class="fa-solid fa-book-open" aria-hidden="true"></i>'
			. $label_html;

		if( $is_external )
		{
			$html .= '<i class="fa-solid fa-arrow-up-right-from-square map-help-ext" aria-hidden="true"></i>';
		}

		$html .= '</a>';

		if( $echo )
		{
			echo $html;
		}

		return $html;
	}
}

if( !function_exists( 'map_render_regulation_link' ) )
{
	/**
	 * Renders the link from a Policy Assistant regulation card to its page on the website.
	 *
	 * @param string $key Regulation key known to MAP_Helpdesk_Links::get(), such as 'regulation_gdpr_like'.
	 * @return void
	 */
	function map_render_regulation_link( $key )
	{
		$url = MAP_Helpdesk_Links::get( $key );

		/* translators: link at the bottom of each regulation card of the Policy Assistant, to the page about that regulation on the My Agile Privacy website */
		$label = __( 'Learn more on our website', 'MAP_txt' );

		echo '<a href="' . esc_url( $url ) . '" class="map-regulation-link" target="_blank" rel="noopener">'
			. esc_html( $label )
			. '<i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>'
			. '<span class="screen-reader-text"> ' . esc_html__( 'opens in a new tab', 'MAP_txt' ) . '</span>'
			. '</a>';
	}
}

if( !function_exists( 'map_render_us_laws_guide_link' ) )
{
	/**
	 * Renders the link from the Policy Assistant to the U.S. state laws guide, only in the languages the guide has.
	 *
	 * @return void
	 */
	function map_render_us_laws_guide_link()
	{
		if( !MAP_Helpdesk_Links::has_language( 'policy_assistant_us_laws' ) )
		{
			return;
		}

		$url = MAP_Helpdesk_Links::get( 'policy_assistant_us_laws' );

		/* translators: link in the United States section of the Policy Assistant to the help desk article explaining how to set up U.S. state privacy laws step by step; opens in a new tab */
		$label = __( 'U.S. state laws: step-by-step guide', 'MAP_txt' );

		echo '<a href="' . esc_url( $url ) . '" class="map-guide-link" target="_blank" rel="noopener">'
			. esc_html( $label )
			. '<i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>'
			. '<span class="screen-reader-text"> ' . esc_html__( 'opens in a new tab', 'MAP_txt' ) . '</span>'
			. '</a>';
	}
}
