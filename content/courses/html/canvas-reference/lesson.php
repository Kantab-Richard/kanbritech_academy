<h2>Understand the topic</h2>
<p>The 2D canvas context has methods for rectangles, paths, text, transforms, and images. Drawing changes the bitmap, not a retained collection of HTML shapes. Save and restore isolate drawing state such as fill color or transforms. Clear the appropriate rectangle before redrawing dynamic content. Provide equivalent text for meaningful charts and diagrams.</p>
<h2>Worked example</h2>
<pre><code>&lt;table&gt;&lt;caption&gt;Common Canvas 2D operations&lt;/caption&gt;&lt;tr&gt;&lt;th scope=&quot;col&quot;&gt;Operation&lt;/th&gt;&lt;th scope=&quot;col&quot;&gt;Purpose&lt;/th&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;fillRect(x, y, w, h)&lt;/td&gt;&lt;td&gt;Fill a rectangle&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;clearRect(x, y, w, h)&lt;/td&gt;&lt;td&gt;Clear pixels&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;beginPath(), moveTo(), lineTo(), stroke()&lt;/td&gt;&lt;td&gt;Build and draw a path&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;arc(x, y, r, start, end)&lt;/td&gt;&lt;td&gt;Add a circular arc&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;fillText(text, x, y)&lt;/td&gt;&lt;td&gt;Draw text&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;save(), restore()&lt;/td&gt;&lt;td&gt;Preserve drawing state&lt;/td&gt;&lt;/tr&gt;&lt;/table&gt;</code></pre>
<p>Angles for arc use radians. A full circle extends from zero to 2 * Math.PI.</p>
<h2>Practice</h2>
<p>Write the commands to draw a filled circle with a radius of 20.</p>
<details><summary>Show a suggested answer</summary><pre><code>ctx.beginPath();
ctx.arc(50, 50, 20, 0, 2 * Math.PI);
ctx.fill();</code></pre></details>
<h2>Common mistake</h2>
<p>Do not assume drawing text on a canvas creates a selectable or semantic text node.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
