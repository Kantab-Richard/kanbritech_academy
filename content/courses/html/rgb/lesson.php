<h2>Understand the topic</h2>
<p>RGB describes the red, green, and blue components of a color. In the common numeric form, each channel ranges from 0 to 255. Equal channels produce shades of gray. An optional alpha value controls opacity, where 0 is transparent and 1 is opaque. Modern CSS permits space-separated channels and a slash before alpha.</p>
<h2>Worked example</h2>
<pre><code>&lt;p style=&quot;background: rgb(220 252 231); color: rgb(20 83 45);&quot;&gt;RGB notice&lt;/p&gt;
&lt;p style=&quot;background: rgb(0 0 0 / 0.1);&quot;&gt;Ten percent opaque black background&lt;/p&gt;</code></pre>
<p>The first paragraph combines a pale green background with darker green text. Alpha affects the specified color rather than making all child text transparent.</p>
<h2>Practice</h2>
<p>Write RGB values for white, black, and a middle gray.</p>
<details><summary>Show a suggested answer</summary><pre><code>white: rgb(255 255 255)
black: rgb(0 0 0)
middle gray: rgb(128 128 128)</code></pre></details>
<h2>Common mistake</h2>
<p>Do not put a percentage sign on ordinary 0-to-255 values. Numeric channels and percentage channels use different scales.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
