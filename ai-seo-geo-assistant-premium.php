<?php
/**
 * Plugin Name:       AISA — AI SEO & GEO Assistant — Premium
 * Plugin URI:        https://aiseoassistant.io
 * Description:       Componente Premium di AISA — AI SEO & GEO Assistant: One-Click SEO, Bulk SEO & GEO, automazione programmata, Extended SEO & Rotation. Si installa accanto al plugin free; le funzioni si attivano con licenza valida.
 * Version:           3.0.2
 * Author:            Ingenium Project
 * Author URI:        https://ingenium-project.com
 * Text Domain:       ai-seo-geo-assistant-premium
 * Requires PHP:      8.0
 * License:           GPL-2.0-or-later
 * Copyright:         © 2026 Ingenium Project
 *
 * ARCHITETTURA 2.0 (ORG-SPLIT-PLAN.md — review .org 07/2026, Guideline 5):
 * da questa versione il codice premium VIVE QUI (prima stava nel free, gated da
 * licenza): One-Click, Bulk, Scheduler, Rotation e la licenza LemonSqueezy sono
 * classi di questo plugin (copiate in build da build-companion.sh, fonte di
 * verità = repo del free). Il free .org non contiene né limiti né license-check.
 * Questo .zip NON sta su WordPress.org: si scarica da aiseoassistant.io dopo
 * l'acquisto e si installa a mano (l'auto-installer è stato rimosso dal free).
 * Un .zip nulled senza licenza non attiva nulla: le feature bootano solo con
 * licenza valida.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'AISA_PREMIUM_VERSION', '3.0.2' );
define( 'AISA_PREMIUM_MIN_FREE', '3.0.1' ); // 22/12/2026 (hotfix 3.0.2): il companion 3.0.1 usa Aisa_Foundation::LEN_ANSWER e altre API nate nel free 3.0.1; con il free 3.0.0 il sito andava in errore fatale (anche il frontend). 08/12/2026: il companion 3.0 usa Aisa_Foundation (Builder, Sync, abilities della Foundation), Aisa_Admin_Nav e Aisa_Settings::apply_attachment_alt() (chiamata senza guardia da Aisa_Geometrix_Fix) che il free 2.1.0 non ha (prima 2.1.0). 07/12/2026: il companion 2.1.0 usa Aisa_Geo_Questions, Aisa_Google_*, nuovi metodi di Geo Radar/Link Check/Seo History che il free 2.0.9 non ha → con un free più vecchio resta spento con l'avviso «aggiorna il free» (prima 1.99.882). Free più nuovo = sempre ok.
define( 'AISA_PREMIUM_DIR', plugin_dir_path( __FILE__ ) );
define( 'AISA_PREMIUM_URL', plugin_dir_url( __FILE__ ) );

/*
 * Le classi premium (copiate dal repo free in fase di build). Require al load
 * del file — sono solo dichiarazioni, niente side effect — così il filtro
 * aisa_rotation_engine (che il free applica a plugins_loaded:10) le trova pronte
 * QUALUNQUE sia l'ordine di caricamento dei due plugin. Guardie doppie: nel repo
 * di sviluppo includes/ può mancare; nella delivery monolitica le classi
 * esistono già nel free (mai ridefinirle).
 */
// NOTA: Aisa_License NON è più qui — vive nel plugin FREE (campo licenza + attivazione online).
// Il companion la usa a runtime (class_exists/instance), non la ridichiara (evita "Cannot redeclare").
foreach ( [
	'Aisa_OneClick'  => 'includes/class-aisa-oneclick.php',
	'Aisa_Bulk'      => 'includes/class-aisa-bulk.php',
	'Aisa_Scheduler' => 'includes/class-aisa-scheduler.php',
	'Aisa_Rotation'  => 'includes/class-aisa-rotation.php',
	// 🔴 ORG-SPLIT (review .org 26/08/2026): il pacchetto pubblico non può contenere
	// funzioni bloccate dalla licenza → applicazione fix del SEO Doctor e Consultant
	// vivono QUI. Nel free .org queste classi semplicemente non esistono.
	'Aisa_Seo_Fix_Apply' => 'includes/class-aisa-seo-fix-apply.php',
	'Aisa_Consultant'    => 'includes/class-aisa-consultant.php',
	// 🔌 Abilities API (MCP): le abilities che SCRIVONO sono premium (§3-bis della
	// SPEC) — la registrazione resta comunque dietro aisa_abilities_enabled().
	'Aisa_Abilities_Pro' => 'includes/class-aisa-abilities-pro.php',
	// 🛠️ 2.0.2 (A1): correzioni all'output del plugin SEO (breadcrumb a un gradino, og:type
	// in home, meta author) — interruttori spenti di default, sezione nella pagina Schema.
	'Aisa_Schema_Corrections' => 'includes/class-aisa-schema-corrections.php',
	// 📖 Leggibilità, fase 1b: «Split long sentences» nel pannello Clarity (anteprima prima/dopo,
	// applicazione solo delle frasi scelte). Lo script readability-rewrite.js sta in assets/js/.
	'Aisa_Readability_Rewrite' => 'includes/class-aisa-readability-rewrite.php',
	// 🧾 3.0 (11/12/2026): llms.txt written with AI. The .org free keeps the free rebuild; the button and the
	// AI branch come from here (hook 'aisa_llmstxt_actions' + filter 'aisa_llmstxt_ai_document' of the free).
	'Aisa_Llmstxt_Ai' => 'includes/foundation-premium/class-aisa-llmstxt-ai.php',
] as $aisa_premium_class => $aisa_premium_inc ) {
	if ( ! class_exists( $aisa_premium_class ) && file_exists( AISA_PREMIUM_DIR . $aisa_premium_inc ) ) {
		require_once AISA_PREMIUM_DIR . $aisa_premium_inc;
	}
}
unset( $aisa_premium_class, $aisa_premium_inc );

final class Aisa_Premium {

	public function __construct() {
		/*
		 * Aggiornamenti del componente. Fuori dal boot e dal controllo licenza:
		 * un cliente la cui licenza è scaduta deve comunque poter aggiornare —
		 * negargli le patch di sicurezza sarebbe punirlo, non proteggerci.
		 * Lecito perché questo componente NON è ospitato su WordPress.org.
		 *
		 * 2026-10-19 (2.0.6, voce 1b — FIX-2026-10-14): prima l'updater si caricava solo con
		 * is_admin(), ma il controllo aggiornamenti gira anche nel cron, in WP-CLI, in WP Toolkit
		 * e in REST: lì il filtro non esisteva e il companion non compariva mai tra gli
		 * aggiornamenti. Ora: subito in admin/cron/CLI/REST; altrove (frontend dei visitatori)
		 * solo due add_action, e il file si include nel momento in cui WordPress scrive il
		 * transient update_plugins o parte una richiesta REST (REST_REQUEST è definita dopo il
		 * caricamento dei plugin). Nessun costo per i visitatori.
		 */
		if ( file_exists( AISA_PREMIUM_DIR . 'class-aisa-premium-updater.php' ) ) {
			if ( self::update_context() ) {
				self::load_updater();
			} else {
				add_action( 'rest_api_init', [ __CLASS__, 'load_updater' ], 0 );
				// Priorità minima: il filtro dell'updater (10) si aggiunge durante questo stesso giro
				// e WP_Hook lo esegue (cron «alternativo», script che includono wp-load.php…).
				add_filter( 'pre_set_site_transient_update_plugins', [ __CLASS__, 'load_updater_passthrough' ], PHP_INT_MIN );
			}
			// All'attivazione (anche dopo un'installazione a mano) la cache della release riparte da zero.
			register_activation_hook( __FILE__, [ __CLASS__, 'on_activate' ] );
		}
		add_action( 'plugins_loaded', [ $this, 'boot' ], 20 ); // DOPO il free (10): la licenza (Aisa_License) la istanzia il free, qui la leggiamo pronta. Il filtro rotation è nel costruttore (già pronto a :10).
		add_action( 'admin_notices', [ $this, 'requirement_notice' ] );
		// Il companion senza il plugin base non fa nulla → si auto-disattiva se il free è spento.
		add_action( 'admin_init', [ $this, 'maybe_self_deactivate' ] );
		add_action( 'admin_notices', [ $this, 'self_deactivated_notice' ] );

		/*
		 * Engine Rotation per il frontend del free: il free (≥ MIN_FREE) chiede
		 * l'engine via filtro a plugins_loaded:10. Registrato QUI al load del
		 * file così c'è sempre, in qualunque ordine i plugin vengano inclusi.
		 */
		add_filter( 'aisa_rotation_engine', static function ( $engine ) {
			if ( $engine ) return $engine; // delivery monolitica: già istanziato dal free
			if ( ! class_exists( 'Aisa_Rotation' ) || ! class_exists( 'Aisa_Dashboard' ) ) return $engine;
			if ( ! self::license_valid() ) return $engine;
			return Aisa_Dashboard::is_active( 'rotation' ) ? new Aisa_Rotation() : $engine;
		} );
	}

	/** Contesti in cui può girare wp_update_plugins() e vanno caricati subito i filtri dell'updater. */
	private static function update_context(): bool {
		return is_admin()
			|| ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() )
			|| ( defined( 'WP_CLI' ) && WP_CLI )
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST );
	}

	/** Include e avvia l'updater (una volta sola per richiesta). Accetta e ignora gli argomenti degli hook. */
	public static function load_updater(): void {
		if ( ! class_exists( 'Aisa_Premium_Updater' ) ) {
			if ( ! file_exists( AISA_PREMIUM_DIR . 'class-aisa-premium-updater.php' ) ) return;
			require_once AISA_PREMIUM_DIR . 'class-aisa-premium-updater.php';
		}
		Aisa_Premium_Updater::boot( __FILE__ ); // __FILE__ = file principale (nella build si chiama aisa-…-premium.php)
	}

	/**
	 * Caricatore pigro sul filtro del transient: carica l'updater e restituisce il valore intatto
	 * (l'iniezione la fa il filtro dell'updater, a priorità 10, nello stesso giro).
	 *
	 * @param mixed $transient
	 * @return mixed
	 */
	public static function load_updater_passthrough( $transient ) {
		self::load_updater();
		return $transient;
	}

	/** Attivazione: si svuota la cache della release (solo un transient di cache, nessun dato). */
	public static function on_activate(): void {
		self::load_updater();
		if ( class_exists( 'Aisa_Premium_Updater' ) ) Aisa_Premium_Updater::purge();
	}

	/** Il plugin free è presente e abbastanza recente? */
	private function free_ok(): bool {
		return defined( 'AISA_VERSION' ) && version_compare( AISA_VERSION, AISA_PREMIUM_MIN_FREE, '>=' );
	}

	/** La licenza è valida su questo sito? (la classe Aisa_License ora vive qui). */
	public static function license_valid(): bool {
		if ( class_exists( 'Aisa_License' ) && Aisa_License::instance() ) {
			return (bool) Aisa_License::instance()->is_active();
		}
		return function_exists( 'aisa_is_premium' ) && aisa_is_premium();
	}

	public function boot(): void {
		if ( ! $this->free_ok() ) return;

		/*
		 * CONTRATTO storico free↔premium: i filtri di sblocco restano per
		 * compatibilità con i free pre-split (delivery) che gate-ano via
		 * aisa_is_unlocked/aisa_feature_allowed. Nel free .org post-split non
		 * c'è nulla da sbloccare: sono no-op innocui.
		 */
		add_filter( 'aisa_is_unlocked', static function ( $unlocked ) {
			return self::license_valid() ? true : $unlocked;
		}, 100 );
		add_filter( 'aisa_feature_allowed', static function ( $allowed, $feature ) {
			return self::license_valid() ? true : $allowed;
		}, 100, 2 );

		/*
		 * Boot delle funzioni premium — SOLO in architettura 2.0 (free .org:
		 * AISA_ORG_BUILD segnala che il free NON le istanzia lui). Nella delivery
		 * monolitica il free le istanzia già: qui non tocchiamo nulla.
		 */
		// La pagina Licenza + validazione la fornisce il plugin FREE (Aisa_License istanziata lì):
		// qui NON la ri-istanziamo. Con licenza valida eroghiamo le FUNZIONI premium.
		if ( defined( 'AISA_ORG_BUILD' ) && self::license_valid() ) {
			if ( class_exists( 'Aisa_OneClick' ) )  new Aisa_OneClick();
			if ( class_exists( 'Aisa_Bulk' ) )      new Aisa_Bulk();
			if ( class_exists( 'Aisa_Scheduler' ) ) new Aisa_Scheduler();
			// Aisa_Seo_Fix_Apply registra i 3 endpoint "applica" che il free .org non
			// dichiara più; Aisa_Consultant è premium per intero (menu + AJAX).
			if ( class_exists( 'Aisa_Seo_Fix_Apply' ) && class_exists( 'Aisa_Seo_Fix' ) ) new Aisa_Seo_Fix_Apply();
			if ( class_exists( 'Aisa_Consultant' ) )  new Aisa_Consultant();
			if ( class_exists( 'Aisa_Abilities_Pro' ) ) new Aisa_Abilities_Pro();
			if ( class_exists( 'Aisa_Schema_Corrections' ) ) new Aisa_Schema_Corrections();
			if ( class_exists( 'Aisa_Readability_Rewrite' ) && class_exists( 'Aisa_Readability' ) ) new Aisa_Readability_Rewrite();
			// 3.0: «Regenerate with AI» for the llms.txt (only where the free has no button of its own).
			if ( class_exists( 'Aisa_Llmstxt_Ai' ) && class_exists( 'Aisa_Settings' ) && method_exists( 'Aisa_Settings', 'llmstxt_ai_builtin' ) ) Aisa_Llmstxt_Ai::boot();
		}

		// Punto di registrazione di eventuali estensioni pro esterne.
		do_action( 'aisa_register_pro_features' );

		// Badge "componente Premium attivo" nella pagina Licenza.
		add_action( 'admin_notices', [ $this, 'active_badge' ] );
	}

	/**
	 * Se il plugin base (free) NON è attivo, il companion si disattiva da solo:
	 * senza il free non ha su cosa agganciarsi. (Se il free è attivo ma solo
	 * troppo vecchio, NON disattiviamo: mostriamo requirement_notice per invitare
	 * ad aggiornare.)
	 */
	public function maybe_self_deactivate(): void {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		// Il base può avere lo slug .org (aisa-…) o quello delivery (ai-seo-geo-assistant).
		if ( is_plugin_active( 'aisa-ai-seo-geo-assistant/aisa-ai-seo-geo-assistant.php' )
			|| is_plugin_active( 'ai-seo-geo-assistant/ai-seo-geo-assistant.php' ) ) return; // free attivo → ok
		if ( defined( 'AISA_VERSION' ) ) return; // il free è caricato per altra via → non toccare
		deactivate_plugins( plugin_basename( __FILE__ ) );
		set_transient( 'aisa_premium_self_deactivated', 1, 60 );
	}

	/** Avviso una tantum dopo l'auto-disattivazione. */
	public function self_deactivated_notice(): void {
		if ( ! get_transient( 'aisa_premium_self_deactivated' ) ) return;
		delete_transient( 'aisa_premium_self_deactivated' );
		if ( ! current_user_can( 'activate_plugins' ) ) return;
		echo '<div class="notice notice-warning is-dismissible"><p>'
			. esc_html__( 'AISA — AI SEO & GEO Assistant — Premium was deactivated automatically because the base plugin "AISA — AI SEO & GEO Assistant" is not active. Activate the base plugin first, then the Premium component.', 'aisa-ai-seo-geo-assistant' )
			. '</p></div>';
	}

	/** Avviso se manca/è troppo vecchio il plugin free. */
	public function requirement_notice(): void {
		if ( $this->free_ok() ) return;
		if ( ! current_user_can( 'activate_plugins' ) ) return;
		$msg = defined( 'AISA_VERSION' )
			? sprintf( /* translators: %1$s: required version; %2$s: present version */ __( 'AISA — AI SEO &amp; GEO Assistant <strong>free</strong> is too old for the Premium component (it needs %1$s or newer, this site has %2$s). Update the free plugin.', 'aisa-ai-seo-geo-assistant' ), esc_html( AISA_PREMIUM_MIN_FREE ), esc_html( AISA_VERSION ) )
			: __( 'The <strong>AISA — AI SEO &amp; GEO Assistant — Premium</strong> component needs the base plugin <strong>AISA — AI SEO &amp; GEO Assistant</strong> (free) to be active.', 'aisa-ai-seo-geo-assistant' );
		echo '<div class="notice notice-warning"><p>' . $msg . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/** Conferma visiva che il componente premium è agganciato (solo pagina Licenza). */
	public function active_badge(): void {
		if ( ! function_exists( 'get_current_screen' ) ) return;
		$screen = get_current_screen();
		if ( ! $screen || strpos( (string) $screen->id, 'aisa-license' ) === false ) return;
		$on = self::license_valid();
		// 2.0.7 (30/10/2026): stesse frasi che il free usa già nella pagina Licenza, così arrivano tradotte dal suo .mo
		// (prima erano in italiano fisso, con un emoji). La versione resta fuori dalla frase.
		$msg = sprintf(
			'%s (v%s)',
			$on
				? __( 'Premium component installed and activated.', 'aisa-ai-seo-geo-assistant' )
				: __( 'The Premium component is installed but the licence is not active: Premium functions are off.', 'aisa-ai-seo-geo-assistant' ),
			esc_html( AISA_PREMIUM_VERSION )
		);
		printf(
			'<div class="notice notice-%s"><p>%s</p></div>',
			esc_attr( $on ? 'success' : 'info' ),
			wp_kses_post( $msg )
		);
	}
}

new Aisa_Premium();
