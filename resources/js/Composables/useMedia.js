import NProgress from 'nprogress'
import {computed, nextTick, ref, unref, watch} from "vue";
import {debounce} from "lodash";
import useNotifications from "@/Composables/useNotifications";

// `filters` narrows and orders what the library lists; a ref, so a change fetches the list again.
const useMedia = (routeName = 'mixpost.media.fetchUploads', routeParams = {}, options = {}) => {
    const {notify} = useNotifications();

    const activeTab = ref('uploads');

    const tabs = computed(() => {
        return {
            'uploads': 'Uploads',
            'stock': 'Stock',
            'gifs': 'GIFs'
        };
    })

    const isLoaded = ref(false);
    const isDownloading = ref(false);
    const isDeleting = ref(false);
    const page = ref(1);
    const items = ref([]);
    const endlessPagination = ref(null);
    const keyword = ref('');

    const selected = ref([]);
    const toggleSelect = (media) => {
        const index = selected.value.findIndex(item => item.id === media.id);

        if (index < 0 && !media.hasOwnProperty('error')) {
            selected.value.push(media);
        }

        if (index >= 0) {
            selected.value.splice(index, 1);
        }
    }

    const deselectAll = () => {
        selected.value = [];
    }

    const isSelected = (media) => {
        const index = selected.value.findIndex(item => item.id === media.id);

        return index !== -1;
    }

    // Each fetch is numbered so a page that arrives after the search or filters changed is dropped
    // instead of being mixed into the new list.
    let lastRequest = 0;

    const fetchItems = (appendResult = true) => {
        if (!page.value) {
            return;
        }

        const request = ++lastRequest;

        NProgress.start();

        axios.get(route(routeName, routeParams), {
            params: {
                ...(unref(options.filters) || {}),
                page: page.value,
                keyword: keyword.value
            }
        }).then(function (response) {
            if (request !== lastRequest) {
                return;
            }

            const nextLink = response.data.links.next;

            if (nextLink) {
                page.value = new URL(nextLink, window.location.origin).searchParams.get('page');
            }

            if (!nextLink) {
                page.value = 0;
            }

            if (!appendResult) {
                items.value = response.data.data;
            }

            if (appendResult) {
                items.value = [...items.value, ...response.data.data];
            }
        }).catch(() => {
            notify('error', 'Error retrieving media. Try again!');
        }).finally(() => {
            NProgress.done();
            isLoaded.value = true;
        });
    }

    const downloadExternal = (items, callback) => {
        isDownloading.value = true;
        NProgress.start();

        axios.post(route('mixpost.media.download', routeParams), {
            items,
            from: activeTab.value,
        }).then((response) => {
            callback(response);
        }).catch(() => {
            notify('error', 'Error downloading media. Try again!');
        }).finally(() => {
            isDownloading.value = false;
            NProgress.done();
            NProgress.remove();
        })
    }

    // A file that has just arrived belongs at the top, whatever order the rest is in.
    const prependItem = (media) => {
        items.value = [media, ...items.value.filter((item) => item.id !== media.id)];
    }

    const updateItem = (media) => {
        items.value = items.value.map((item) => item.id === media.id ? {...item, ...media} : item);
        selected.value = selected.value.map((item) => item.id === media.id ? {...item, ...media} : item);
    }

    const removeItems = (ids) => {
        items.value = items.value.filter((item) => !ids.includes(item.id));
        selected.value = selected.value.filter((item) => !ids.includes(item.id));
    }

    const deletePermanently = (items, callback) => {
        isDeleting.value = true;
        NProgress.start();

        axios.delete(route('mixpost.media.delete', routeParams), {
            data: {
                items
            }
        }).then(() => {
            callback();
        }).catch(() => {
            notify('error', 'Error deleting media. Try again!');
        }).finally(() => {
            isDeleting.value = false;
            NProgress.done();
            NProgress.remove();
        })
    }

    const createObserver = () => {
        const observer = new IntersectionObserver((entries) => {
            const isIntersecting = entries[0].isIntersecting;

            if (isIntersecting) {
                fetchItems();
            }
        });

        nextTick(() => {
            observer.observe(endlessPagination.value);
        });
    }

    const refresh = () => {
        page.value = 1;
        fetchItems(false);
    }

    watch(keyword, debounce(refresh, 300));

    if (options.filters) {
        watch(() => JSON.stringify(unref(options.filters)), refresh);
    }

    return {
        activeTab,
        tabs,
        isLoaded,
        isDownloading,
        isDeleting,
        keyword,
        page,
        items,
        endlessPagination,
        selected,
        downloadExternal,
        deletePermanently,
        updateItem,
        removeItems,
        prependItem,
        refresh,
        createObserver,
        toggleSelect,
        deselectAll,
        isSelected
    }
}

export default useMedia;
