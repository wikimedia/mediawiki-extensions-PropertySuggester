<?php

namespace PropertySuggester;

use MediaWiki\Output\Hook\BeforePageDisplayHook;
use MediaWiki\Output\OutputPage;
use MediaWiki\Registration\ExtensionRegistry;
use MediaWiki\ResourceLoader\Hook\ResourceLoaderRegisterModulesHook;
use MediaWiki\ResourceLoader\ResourceLoader;
use MediaWiki\Skin\Skin;
use MobileContext;
use Wikibase\DataModel\Entity\Item;
use Wikibase\Lib\Store\EntityNamespaceLookup;

/**
 * @author BP2013N2
 * @license GPL-2.0-or-later
 */
final class Hooks implements
	BeforePageDisplayHook,
	ResourceLoaderRegisterModulesHook
{

	public function __construct(
		private readonly ExtensionRegistry $extensionRegistry,
		private readonly EntityNamespaceLookup $entityNamespaceLookup,
		private readonly ?MobileContext $mobileContext,
	) {
	}

	/**
	 * Handler for the BeforePageDisplay hook, injects special behaviour
	 * for PropertySuggestions in the EntitySuggester (if page is in EntityNamespace)
	 *
	 * @param OutputPage $out
	 * @param Skin $skin
	 */
	public function onBeforePageDisplay( $out, $skin ): void {
		if ( $out->getRequest()->getCheck( 'nosuggestions' ) ) {
			return;
		}

		$itemNamespace = $this->entityNamespaceLookup->getEntityNamespace( Item::ENTITY_TYPE );

		if ( $out->getTitle() === null || $out->getTitle()->getNamespace() !== $itemNamespace ) {
			return;
		}

		if ( $this->mobileContext !== null && $this->mobileContext->shouldDisplayMobileView() ) {
			// Wikibase currently does not support editing statements on mobile,
			// so no need for PropertySuggester either.
			return;
		}

		$out->addModules( 'propertySuggester.suggestions' );
	}

	public function onResourceLoaderRegisterModules( ResourceLoader $resourceLoader ): void {
		$module = [
			'localBasePath' => dirname( __DIR__ ) . '/modules',
			'remoteExtPath' => 'PropertySuggester/modules',
			'packageFiles' => [
				'hook.js',
				'PropertySuggester.js',
				[
					'name' => 'config.json',
					'config' => [
						'PropertySuggesterABTestingState',
					],
				],
				[
					'name' => 'schemas.json',
					'content' => [],
				],
			],
			'dependencies' => [
				'wikibase.view.ControllerViewFactory',
			],
		];

		if ( $this->extensionRegistry->isLoaded( 'EventLogging' ) ) {
			$module['dependencies'][] = 'ext.eventLogging';
			$schemas = $this->extensionRegistry->getAttribute( 'EventLoggingSchemas' );
			$clientSchema = $schemas['PropertySuggesterClientSidePropertyRequest'];
			$module['packageFiles'][3]['content']['PropertySuggesterClientSidePropertyRequest'] = $clientSchema;
		}

		$resourceLoader->register( 'propertySuggester.suggestions', $module );
	}

}
