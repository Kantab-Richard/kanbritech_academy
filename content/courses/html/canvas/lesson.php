<h2>Understand the topic</h2>
<p>Canvas provides a bitmap drawing surface controlled with JavaScript. Set the element width and height for the drawing coordinate system, then obtain a rendering context. CSS can resize its display but does not change the underlying drawing resolution. Canvas pixels do not create semantic elements, so provide equivalent text or data for information conveyed by the drawing.</p>
<h2>Worked example</h2>
<pre><code>&lt;canvas id=&quot;chart&quot; width=&quot;300&quot; height=&quot;130&quot; role=&quot;img&quot; aria-label=&quot;Workshop places: HTML 12, CSS 8&quot;&gt;Workshop places: HTML 12, CSS 8.&lt;/canvas&gt;
&lt;p&gt;HTML: 12 places. CSS: 8 places.&lt;/p&gt;
&lt;script&gt;
const ctx = document.querySelector(&quot;#chart&quot;).getContext(&quot;2d&quot;);
if (ctx) {
  ctx.fillStyle = &quot;#15803d&quot;; ctx.fillRect(20, 20, 240, 30);
  ctx.fillStyle = &quot;#0369a1&quot;; ctx.fillRect(20, 70, 160, 30);
}
&lt;/script&gt;</code></pre>
<p>fillRect draws a rectangle from x,y with a given width and height. The paragraph supplies the same data as the bars so the values are not available only as pixels.</p>
<h2>Practice</h2>
<p>Write a red rectangle at coordinate 10,20 with width 80 and height 40.</p>
<details><summary>Show a suggested answer</summary><pre><code>ctx.fillStyle = &quot;#b91c1c&quot;;
ctx.fillRect(10, 20, 80, 40);</code></pre></details>
<h2>Common mistake</h2>
<p>Do not stretch a small canvas with CSS and expect sharper pixels. Drawing-buffer dimensions and display dimensions are different.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
