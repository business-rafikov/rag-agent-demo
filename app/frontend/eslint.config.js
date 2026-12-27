import js from '@eslint/js'
import prettier from 'eslint-config-prettier'
import vue from 'eslint-plugin-vue'
import globals from 'globals'

// Names of values that are only true or false: claude/main/coding.md
const named = '/^(is|has|can|may|must|should|was|in)[A-Z]/'
const message = 'The name does not show that the value is true or false, such as isBusy.'

export default [
  { ignores: ['dist'] },
  js.configs.recommended,
  ...vue.configs['flat/recommended'],
  prettier,
  {
    languageOptions: { globals: globals.browser },
    rules: {
      'max-depth': ['error', 3],
      eqeqeq: 'error',
      'no-var': 'error',
      'prefer-const': 'error',
      'no-restricted-syntax': [
        'error',
        { selector: `VariableDeclarator[id.name!=${named}][init.raw=/^(true|false)$/]`, message },
        { selector: `VariableDeclarator[id.name!=${named}][init.type='UnaryExpression'][init.operator='!']`, message },
        {
          selector: `VariableDeclarator[id.name!=${named}][init.type='BinaryExpression'][init.operator=/^(===|!==|<|>|<=|>=)$/]`,
          message,
        },
        {
          selector: `VariableDeclarator[id.name!=${named}][init.callee.name='ref'][init.arguments.0.raw=/^(true|false)$/]`,
          message,
        },
        {
          selector: `VariableDeclarator[id.name!=${named}][init.callee.name='computed'][init.arguments.0.body.operator=/^(===|!==|<|>|<=|>=|!)$/]`,
          message,
        },
        {
          selector: `CallExpression[callee.name='defineProps'] Property[key.name!=${named}][value.properties.0.value.name='Boolean']`,
          message,
        },
      ],

      'vue/component-api-style': ['error', ['script-setup']],
      'vue/define-macros-order': 'error',
      'vue/no-unused-refs': 'error',
      'vue/no-useless-v-bind': 'error',
      'vue/prefer-true-attribute-shorthand': 'error',
    },
  },
]
