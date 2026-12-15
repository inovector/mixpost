// Lite has no theming: the colours come from the fixed design tokens in themeDefaults.css.
const useTheme = () => {
  const cssVar = name => getComputedStyle(document.documentElement).getPropertyValue(name).trim()

  const getChartDataSetColors = () => {
    return {
      success: `rgb(122, 186, 120, 1)`,
      danger: `rgb(239, 68, 68, 1)`
    }
  }

  const getChartChromeColors = () => {
    return {
      label: cssVar('--chart-label'),
      grid: cssVar('--chart-grid'),
      axis: cssVar('--chart-axis')
    }
  }

  const getDefaultChartDataSetColors = () => {
    const primary = cssVar('--color-primary-500')

    return {
      borderColor: primary,
      pointBackgroundColor: primary,
      pointBorderColor: primary
    }
  }

  return {
    getChartDataSetColors,
    getChartChromeColors,
    getDefaultChartDataSetColors
  }
}

export default useTheme
