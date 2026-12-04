<h2>Understand the topic</h2>
<p>An image map associates different regions of one image with different links. The img usemap value references a map name. Each area defines a shape, coordinates, destination, and text alternative. Coordinates correspond to image pixels, so a map needs care when the displayed size changes. A normal list of links is often easier to maintain and use.</p>
<h2>Worked example</h2>
<pre><code>&lt;img src=&quot;/assets/icons/kanbritech_favicon.png&quot; alt=&quot;Academy links&quot; width=&quot;96&quot; height=&quot;96&quot; usemap=&quot;#academy-map&quot;&gt;
&lt;map name=&quot;academy-map&quot;&gt;
  &lt;area shape=&quot;rect&quot; coords=&quot;0,0,96,96&quot; href=&quot;#academy&quot; alt=&quot;Academy information&quot;&gt;
&lt;/map&gt;
&lt;h2 id=&quot;academy&quot;&gt;Academy information&lt;/h2&gt;</code></pre>
<p>The rectangular area covers the displayed 96-by-96 image. For a production map, match coordinates to the actual image dimensions and provide equivalent text links.</p>
<h2>Practice</h2>
<p>Write a circular area centred at 50,50 with radius 20 and a useful alternative.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;area shape=&quot;circle&quot; coords=&quot;50,50,20&quot; href=&quot;library.html&quot; alt=&quot;Library information&quot;&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not use vague alternatives such as &quot;area one&quot;. Each area is a link and needs a meaningful accessible name.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
