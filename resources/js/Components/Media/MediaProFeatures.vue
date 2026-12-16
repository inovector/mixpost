<script setup>
import ProFeaturesPanel from '../Pro/ProFeaturesPanel.vue'
import FolderIcon from '../../Icons/FolderMini.vue'
import StarIcon from '../../Icons/StarMini.vue'
import ClockIcon from '../../Icons/ClockMini.vue'
import UploadFolderIcon from '../../Icons/FolderPlusMini.vue'
import SparklesIcon from '../../Icons/SparklesMini.vue'
import LinkIcon from '../../Icons/LinkMini.vue'

const groups = [
  {
    title: '',
    items: [
      { placement: 'media_new_folder', icon: FolderIcon, label: 'Folders' },
      { placement: 'media_favorites', icon: StarIcon, label: 'Favorites' },
      { placement: 'media_recents', icon: ClockIcon, label: 'Recents' },
      { placement: 'media_upload_folder', icon: UploadFolderIcon, label: 'Upload a folder' },
      { placement: 'media_upload_ai', icon: SparklesIcon, label: 'AI images' },
      { placement: 'media_upload_url', icon: LinkIcon, label: 'Add from a URL' }
    ]
  }
]
</script>
<template>
  <ProFeaturesPanel :groups="groups" placement="media_panel" compact />
</template>
