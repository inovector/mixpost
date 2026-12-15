import { ref } from 'vue'
import { parseISO } from 'date-fns'
import { isDateTimePast } from '@/helpers'
import useNotifications from '@/Composables/useNotifications'

// A post that has already gone out, or is on its way, has no schedule left to move.
const MOVABLE_STATUSES = ['DRAFT', 'SCHEDULED']

// The week grid gives an hour per row, which is coarser than anyone plans in. The drop reads the
// pointer inside the row and lands on the nearest quarter, the way the time picker offers them.
const SNAP_MINUTES = 15

// Moves a post to the slot it was dropped on. The grid hands the whole gesture to one delegated
// set of listeners: a week is 168 slots and a month 42, and a calendar that attached its own
// handler to each of them would pay for every cell to learn what only the hovered one does.
//
// Nothing is written until the drop, and what the drop writes is applied to the rendered post
// before the request leaves. The response replaces the guess, since only the server can say how
// the new time reads.
const useCalendarDragDrop = timeZone => {
  const { notify } = useNotifications()

  const draggedPost = ref(null)
  const activeSlot = ref(null)

  const canDrag = post => MOVABLE_STATUSES.includes(post.status)

  const isDragged = post => draggedPost.value?.id === post.id

  // The month has one cell per day and the week one per hour, so a day cell answers for whichever
  // minute the dragged post carries into it.
  const isActiveSlot = (date, hour = null) => {
    const slot = activeSlot.value

    if (!slot || slot.date !== date) {
      return false
    }

    return hour === null || slot.time.slice(0, 2) === hour.slice(0, 2)
  }

  const snapToPointer = (element, event, hour) => {
    const { top, height } = element.getBoundingClientRect()

    if (!height) {
      return hour
    }

    const steps = Math.round(((event.clientY - top) / height) * (60 / SNAP_MINUTES))
    const minutes = Math.min(Math.max(steps, 0), 60 / SNAP_MINUTES - 1) * SNAP_MINUTES

    return `${hour.slice(0, 2)}:${String(minutes).padStart(2, '0')}`
  }

  // A day cell states no time and keeps the one the post already had: dragging a post across the
  // month moves the day it goes out on, not the hour it was picked for.
  const resolveSlot = event => {
    const element = event.target.closest('[data-drop-date]')

    if (!element) {
      return null
    }

    const { dropDate, dropTime } = element.dataset

    if (!dropTime) {
      return { date: dropDate, time: draggedPost.value.scheduled_at.time }
    }

    return { date: dropDate, time: snapToPointer(element, event, dropTime) }
  }

  const isDroppable = slot => {
    if (!slot) {
      return false
    }

    return !isDateTimePast(parseISO(`${slot.date} ${slot.time}`), timeZone)
  }

  const startDrag = (event, post) => {
    if (!canDrag(post)) {
      event.preventDefault()

      return
    }

    draggedPost.value = post

    event.dataTransfer.effectAllowed = 'move'

    // Firefox starts no drag at all without a payload.
    event.dataTransfer.setData('text/plain', post.id)

    // The card carries a thumbnail, which the browser would otherwise drag on its own the moment
    // the gesture starts on it. Naming the card keeps one image whatever was grabbed, and the
    // offset keeps it under the cursor where it was picked up.
    const { left, top } = event.currentTarget.getBoundingClientRect()

    event.dataTransfer.setDragImage(event.currentTarget, event.clientX - left, event.clientY - top)
  }

  const endDrag = () => {
    draggedPost.value = null
    activeSlot.value = null
  }

  const dragOver = event => {
    if (!draggedPost.value) {
      return
    }

    const slot = resolveSlot(event)

    if (!isDroppable(slot)) {
      activeSlot.value = null
      event.dataTransfer.dropEffect = 'none'

      return
    }

    // Only a prevented dragover accepts a drop, so a past slot never becomes one.
    event.preventDefault()
    event.dataTransfer.dropEffect = 'move'

    if (activeSlot.value?.date !== slot.date || activeSlot.value.time !== slot.time) {
      activeSlot.value = slot
    }
  }

  // Leaving is reported for every step between two cells as well, so the highlight is dropped only
  // once the pointer is out of the grid itself.
  const dragLeave = event => {
    if (event.currentTarget.contains(event.relatedTarget)) {
      return
    }

    activeSlot.value = null
  }

  const isStillAt = (post, { date, time }) =>
    post.scheduled_at.date === date && post.scheduled_at.time === time

  const move = (post, slot) => {
    const previousSchedule = post.scheduled_at
    const previousStatus = post.status

    post.scheduled_at = { ...previousSchedule, date: slot.date, time: slot.time }

    // A second move of the same card may well be made before the first one is answered, and the
    // answer to a move that has been overtaken says nothing about where the card is now.
    const restore = () => {
      if (!isStillAt(post, slot)) {
        return
      }

      post.scheduled_at = previousSchedule
      post.status = previousStatus
    }

    axios
      .patch(route('mixpost.posts.scheduledAt', { post: post.id }), slot)
      .then(({ data }) => {
        if (!isStillAt(post, slot)) {
          return
        }

        post.scheduled_at = data.scheduled_at
        post.status = data.status
      })
      .catch(error => {
        restore()

        if (error.response?.status === 422) {
          notify('error', error.response.data.errors)
          return
        }

        notify('error', error.response?.data?.message || 'The post could not be moved.')
      })
  }

  const drop = event => {
    event.preventDefault()

    const post = draggedPost.value

    if (!post) {
      return
    }

    const slot = resolveSlot(event)

    endDrag()

    if (!isDroppable(slot) || isStillAt(post, slot)) {
      return
    }

    move(post, slot)
  }

  return {
    activeSlot,
    canDrag,
    isDragged,
    isActiveSlot,
    startDrag,
    endDrag,
    dragOver,
    dragLeave,
    drop
  }
}

export default useCalendarDragDrop
