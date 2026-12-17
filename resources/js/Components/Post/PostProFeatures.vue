<script setup>
import ProFeaturesPanel from '../Pro/ProFeaturesPanel.vue'
import { PRO_NETWORKS } from '@/Constants/ProNetworks'
import HashtagIcon from '../../Icons/HashtagMini.vue'
import VariableIcon from '../../Icons/VariableMini.vue'
import TemplateIcon from '../../Icons/RectangleStackMini.vue'
import SparklesIcon from '../../Icons/SparklesMini.vue'
import QueueIcon from '../../Icons/ForwardMini.vue'
import FirstCommentIcon from '../../Icons/PlusCircleMini.vue'
import ReelIcon from '../../Icons/PlayMini.vue'
import CommentsIcon from '../../Icons/ChatBubbleLeftRightMini.vue'

const groups = [
  {
    title: 'Write faster',
    items: [
      {
        placement: 'editor_ai',
        icon: SparklesIcon,
        label: 'AI Assistant',
        desc: 'Draft a post from an idea, or shorten and rephrase yours.'
      },
      {
        placement: 'editor_hashtags',
        icon: HashtagIcon,
        label: 'Hashtag groups',
        desc: 'Save the hashtags of a topic and add them in one click.'
      },
      {
        placement: 'editor_variables',
        icon: VariableIcon,
        label: 'Variables',
        desc: 'Reuse a link, a signature or an offer in every post.'
      },
      {
        placement: 'editor_templates',
        icon: TemplateIcon,
        label: 'Templates',
        desc: 'Start a recurring post from a saved one.'
      }
    ]
  },
  {
    title: 'Publish smarter',
    items: [
      {
        placement: 'composer_queue',
        icon: QueueIcon,
        label: 'Queue',
        desc: 'Add the post to your next free posting time.'
      },
      {
        placement: 'editor_first_comment',
        icon: FirstCommentIcon,
        label: 'First comment',
        desc: 'Keep links and hashtags out of the caption.'
      },
      {
        placement: 'editor_reels_stories',
        icon: ReelIcon,
        label: 'Reels & Stories',
        desc: 'Publish a Facebook video as a Reel or a Story, not only as a feed post.'
      }
    ]
  },
  {
    title: 'Work as a team',
    items: [
      {
        placement: 'editor_comments',
        icon: CommentsIcon,
        label: 'Comments & activity',
        desc: 'Discuss the post with your team and see who changed what.'
      }
    ]
  },
  {
    title: 'Post to more networks',
    placement: 'editor_networks',
    networks: PRO_NETWORKS
  }
]
</script>
<template>
  <!-- The warm surface and the light along its edges are the ones the upgrade modal and the Pro label
       wear, so the panel reads as the place Pro lives rather than as one more settings list. -->
  <div>
    <div class="rounded-default surface-navigation shadow-pro-soft p-base">
      <ProFeaturesPanel :groups="groups" placement="editor_panel" :with-heading="false" />
    </div>
  </div>
</template>
