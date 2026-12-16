import BlueskyIcon from '@/Icons/Bluesky.vue'
import FacebookIcon from '@/Icons/Facebook.vue'
import LinkIcon from '@/Icons/Link.vue'
import MastodonIcon from '@/Icons/Mastodon.vue'
import PixelfedIcon from '@/Icons/Pixelfed.vue'
import TwitterIcon from '@/Icons/Twitter.vue'

// One entry per provider, so a new platform is added in one place. `text` colours the glyph on its
// own; `badge` is the plate it sits on in white, and `ring` replaces the plate's white edge where
// that would vanish.
const facebook = { icon: FacebookIcon, text: 'text-facebook', badge: 'bg-facebook' }

const PROVIDER_APPEARANCE = {
  facebook,
  facebook_page: facebook,
  facebook_group: facebook,
  twitter: { icon: TwitterIcon, text: 'text-fg-neutral-primary', badge: 'bg-provider-mono' },
  mastodon: { icon: MastodonIcon, text: 'text-mastodon', badge: 'bg-mastodon' },
  pixelfed: { icon: PixelfedIcon, text: 'text-pixelfed', badge: 'bg-pixelfed' },
  bluesky: { icon: BlueskyIcon, text: 'text-bluesky', badge: 'bg-bluesky' }
}

const FALLBACK_APPEARANCE = {
  icon: LinkIcon,
  text: 'text-fg-neutral-secondary',
  badge: 'bg-fg-neutral-secondary'
}

export const providerAppearance = provider => PROVIDER_APPEARANCE[provider] || FALLBACK_APPEARANCE
