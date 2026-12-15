import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { format } from 'date-fns'
import { utcToZonedTime } from 'date-fns-tz'

const REFRESH_INTERVAL = 60000

// Keeps "today" honest in a tab left open past midnight, which a plain computed cannot do:
// it has no reactive dependency on the clock and stays frozen on the day it was first read.
const useCalendarToday = getTimeZone => {
  const zonedNow = () => utcToZonedTime(new Date().toISOString(), getTimeZone())

  const now = ref(zonedNow())

  const today = computed(() => format(now.value, 'yyyy-MM-dd'))

  let timer = null

  onMounted(() => {
    timer = setInterval(() => {
      now.value = zonedNow()
    }, REFRESH_INTERVAL)
  })

  onBeforeUnmount(() => {
    clearInterval(timer)
  })

  return {
    now,
    today
  }
}

export default useCalendarToday
