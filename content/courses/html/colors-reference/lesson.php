<h2>Understand the topic</h2>
<p>Common CSS color notations include named colors, hexadecimal RGB, rgb(), and hsl(). The same notation can be used with color, background-color, border-color, and other color-accepting properties. Alpha adds transparency, so the effective contrast depends on what is behind the color. A palette reference helps consistency but does not replace contrast testing.</p>
<h2>Worked example</h2>
<pre><code>&lt;table&gt;&lt;caption&gt;Equivalent color notation examples&lt;/caption&gt;&lt;tr&gt;&lt;th scope=&quot;col&quot;&gt;Notation&lt;/th&gt;&lt;th scope=&quot;col&quot;&gt;Example&lt;/th&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;Named&lt;/td&gt;&lt;td&gt;red&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;Hex&lt;/td&gt;&lt;td&gt;#ff0000&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;RGB&lt;/td&gt;&lt;td&gt;rgb(255 0 0)&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;HSL&lt;/td&gt;&lt;td&gt;hsl(0 100% 50%)&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;Transparent RGB&lt;/td&gt;&lt;td&gt;rgb(255 0 0 / 0.5)&lt;/td&gt;&lt;/tr&gt;&lt;/table&gt;</code></pre>
<p>The first four examples represent red. The final example is half-opaque red, which blends with its background.</p>
<h2>Practice</h2>
<p>Write a reusable CSS custom property for a dark green text color.</p>
<details><summary>Show a suggested answer</summary><pre><code>:root { --notice-text: #14532d; }
.notice { color: var(--notice-text); }</code></pre></details>
<h2>Common mistake</h2>
<p>A color reference is not a guarantee of readable combinations. Check actual foreground and background pairs.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
