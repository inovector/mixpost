import { markRaw } from 'vue'
import InstagramIcon from '@/Icons/Instagram.vue'
import LinkedinIcon from '@/Icons/Linkedin.vue'
import TikTokIcon from '@/Icons/TikTok.vue'
import YoutubeIcon from '@/Icons/Youtube.vue'
import GBPIcon from '@/Icons/GBP.vue'
import PinterestIcon from '@/Icons/Pinterest.vue'
import ThreadsIcon from '@/Icons/Threads.vue'

// The networks only Pro connects, most connected first.
export const PRO_NETWORKS = [
  { name: 'Instagram', icon: markRaw(InstagramIcon), colorClass: 'text-instagram' },
  { name: 'LinkedIn', icon: markRaw(LinkedinIcon), colorClass: 'text-linkedin' },
  { name: 'TikTok', icon: markRaw(TikTokIcon), colorClass: 'text-fg-neutral-primary' },
  { name: 'YouTube', icon: markRaw(YoutubeIcon), colorClass: 'text-youtube' },
  { name: 'Google Business', icon: markRaw(GBPIcon), colorClass: '' },
  { name: 'Pinterest', icon: markRaw(PinterestIcon), colorClass: 'text-pinterest' },
  { name: 'Threads', icon: markRaw(ThreadsIcon), colorClass: 'text-fg-neutral-primary' }
]
