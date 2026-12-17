import emitter from '@/Services/emitter'

// Laravel validation errors, as an axios 422 body ({ field: [messages] }) or as Inertia's error bag
// ({ field: message }), turned into one line per message.
const errorsToString = errors =>
  Object.values(errors)
    .map(messages => (Array.isArray(messages) ? messages.join('\n') : messages))
    .join('\n')

const useNotifications = () => {
  // A toast given a `group` replaces the one of the same group still on screen — an offer to undo
  // is only honest for the latest change.
  const notify = (variant, message, button, { group = null } = {}) => {
    if (typeof message !== 'object' || message === null) {
      emitter.emit('notify', { variant, message, button, group })
      return
    }

    if (axios.isAxiosError(message)) {
      if (message.response?.status === 422) {
        emitter.emit('notify', {
          variant,
          message: errorsToString(message.response.data.errors),
          button
        })
      }

      if (message.response?.status === 500) {
        emitter.emit('notify', { variant, message: message.message, button })
      }

      return
    }

    emitter.emit('notify', { variant, message: errorsToString(message), button, group })
  }

  return {
    notify
  }
}

export default useNotifications
