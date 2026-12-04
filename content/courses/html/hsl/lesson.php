<h2>Understand the topic</h2>
<p>HSL represents hue, saturation, and lightness. Hue is an angle around a color wheel: red is near 0 degrees, green near 120, and blue near 240. Saturation describes color intensity and lightness describes the distance between black and white. HSL is useful when you want related colors with different lightness values.</p>
<h2>Worked example</h2>
<pre><code>&lt;p style=&quot;background: hsl(150 60% 92%); color: hsl(150 60% 22%);&quot;&gt;A related color pair&lt;/p&gt;</code></pre>
<p>Both colors use the same hue and saturation while lightness differs. This creates a related pair, but contrast should still be measured.</p>
<h2>Practice</h2>
<p>Write a blue HSL color and a paler background with the same hue.</p>
<details><summary>Show a suggested answer</summary><pre><code>text: hsl(220 70% 30%)
background: hsl(220 70% 95%)</code></pre></details>
<h2>Common mistake</h2>
<p>Saturation and lightness require percentages. A lightness of 50% does not guarantee equal perceived brightness across hues.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
