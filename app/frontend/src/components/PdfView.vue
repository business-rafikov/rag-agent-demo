<script setup>
import * as pdfjs from 'pdfjs-dist'
import worker from 'pdfjs-dist/build/pdf.worker.min.mjs?url'
import { nextTick, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from 'vue'

const props = defineProps({
  document: { type: Number, required: true },
  pages: { type: Array, required: true },
  highlight: { type: Object, default: null },
})

pdfjs.GlobalWorkerOptions.workerSrc = worker

const root = useTemplateRef('root')
const error = ref('')
let task
let observer

/** Pages are drawn when they come into view, so long documents open quickly. */
async function draw(pdf, box) {
  const page = await pdf.getPage(Number(box.dataset.page))
  const scale = (box.clientWidth / page.getViewport({ scale: 1 }).width) * Math.min(window.devicePixelRatio || 1, 2)
  const viewport = page.getViewport({ scale })
  const canvas = box.querySelector('canvas')
  canvas.width = viewport.width
  canvas.height = viewport.height
  await page.render({ canvas, viewport }).promise
}

async function show() {
  await nextTick()
  const mark =
    root.value?.querySelector('.mark') ??
    (props.highlight && root.value?.querySelector(`[data-page="${props.highlight.page}"]`))
  mark?.scrollIntoView({ block: 'center' })
}

onMounted(async () => {
  try {
    task = pdfjs.getDocument({
      url: `/api/documents/${props.document}/file`,
      isEvalSupported: false,
      enableXfa: false,
    })
    const pdf = await task.promise
    observer = new IntersectionObserver(
      (entries) => {
        for (const { isIntersecting, target } of entries) {
          if (!isIntersecting) continue
          observer.unobserve(target)
          draw(pdf, target).catch(() => (error.value = 'A page could not be shown.'))
        }
      },
      { rootMargin: '300px' },
    )
    root.value.querySelectorAll('[data-page]').forEach((box) => observer.observe(box))
  } catch {
    error.value = 'The document could not be shown. Open the original file instead.'
  }
  show()
})
onBeforeUnmount(() => {
  observer?.disconnect()
  task?.destroy()
})
watch(() => props.highlight, show)

const getPlace = ([left, top, right, bottom], page) => ({
  left: `${(left / page.width) * 100}%`,
  top: `${(top / page.height) * 100}%`,
  width: `${((right - left) / page.width) * 100}%`,
  height: `${((bottom - top) / page.height) * 100}%`,
})
</script>

<template>
  <div ref="root" class="pdf">
    <p v-if="error" class="notice bad" role="alert">{{ error }}</p>
    <div
      v-for="page in pages"
      :key="page.number"
      class="page"
      :data-page="page.number"
      :style="{ aspectRatio: `${page.width} / ${page.height}` }"
    >
      <canvas :aria-label="`Page ${page.number}`" role="img" />
      <template v-if="highlight?.page === page.number">
        <span v-for="(r, i) in highlight.rectangles" :key="i" class="mark" :style="getPlace(r, page)" />
      </template>
    </div>
  </div>
</template>
