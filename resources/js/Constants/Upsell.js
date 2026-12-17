// Every link from Lite to mixpost.app is built here, so the traffic reads the same way in the site's
// analytics:
//   utm_source   always mixpost_lite: the click came from inside a Lite installation
//   utm_medium   always in_app
//   utm_campaign what the link offers: upgrade_pro or try_cloud
//   utm_content  where in Lite it was clicked, such as home_card or editor_ai
//   utm_term     how it was shown: inline on the page, or in the upgrade modal
export const UPSELL_CAMPAIGN = {
  UPGRADE_PRO: 'upgrade_pro',
  TRY_CLOUD: 'try_cloud'
}

export const UPSELL_SURFACE = {
  INLINE: 'inline',
  MODAL: 'modal'
}

const PAGES = {
  [UPSELL_CAMPAIGN.UPGRADE_PRO]: 'https://mixpost.app/self-hosted',
  [UPSELL_CAMPAIGN.TRY_CLOUD]: 'https://mixpost.app/pricing'
}

export const upsellUrl = (campaign, placement, surface = UPSELL_SURFACE.INLINE) => {
  const params = new URLSearchParams({
    utm_source: 'mixpost_lite',
    utm_medium: 'in_app',
    utm_campaign: campaign,
    utm_content: placement || 'unknown',
    utm_term: surface
  })

  return `${PAGES[campaign]}?${params.toString()}`
}

// Prices as mixpost.app lists them, excluding VAT: Pro on /self-hosted, Cloud on /pricing. Update here when the pricing page changes.
export const UPSELL_PRICES = {
  PRO: '$299',
  CLOUD_FROM: '$29',
  CLOUD_TRIAL_DAYS: 7
}
